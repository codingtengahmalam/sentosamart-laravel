<?php

namespace App\Monitoring\Actions;

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Enums\StoreStatus;
use App\Models\Pull;
use App\Models\Store;
use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemException;
use App\Monitoring\StoreSystem\StoreSystemResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * One Pull of one Store at a Reference Time, shared by the sales, stock and Member Pulls:
 * - it holds a lock per Store and kind, so two Pulls of the same Store and kind never run at
 *   the same time; while another one holds it, this one doesn't run (Locked, nothing recorded);
 * - inside the lock, on a fresh copy of the Store, a Deactivated Store is never pulled
 *   (Skipped, nothing recorded), nor is any Store a kind's skipReason() refuses;
 * - a failure is recorded as a failed Pull with its error and changes nothing else;
 * - a success is recorded, moves the Store's last successful Pull of the kind forward, and
 *   the first one turns a Not Connected Store into a connected one, which locks its Region;
 * - after a success, the Store's open Late Period closes once every kind is within 2 hours
 *   of the Reference Time again (no email), before the kind's own afterSuccess().
 */
abstract class PullFromStoreSystem
{
    public function __construct(protected readonly StoreSystemResolver $storeSystems) {}

    /**
     * The Action that pulls a kind.
     */
    public static function for(PullKind $kind): self
    {
        return match ($kind) {
            PullKind::Sales => app(PullSales::class),
            PullKind::Stock => app(PullStock::class),
            PullKind::Members => app(PullMembers::class),
        };
    }

    /**
     * The cache lock key of a Store and kind.
     */
    public static function lockKey(Store $store, PullKind $kind): string
    {
        return "monitoring:pull:{$store->id}:{$kind->value}";
    }

    abstract public function kind(): PullKind;

    /**
     * Reads the Store System and saves what it sent.
     *
     * @return int The number of records received.
     *
     * @throws StoreSystemException when the Store System fails or breaks the contract.
     */
    abstract protected function pull(Store $store, StoreSystem $storeSystem, CarbonImmutable $referenceTime): int;

    /**
     * Why this Store is not pulled at this Reference Time, or null to pull it. Decided inside
     * the lock on a fresh copy of the Store. A Deactivated Store is never pulled; a kind that
     * opts in (earlierReferenceTimeSkipReason()) skips a Reference Time before the Store's last
     * successful Pull of the kind, so an older picture never overwrites a newer one; a kind may
     * add its own reasons.
     */
    protected function skipReason(Store $store, CarbonImmutable $referenceTime): ?string
    {
        if ($store->status === StoreStatus::Deactivated) {
            return 'Toko nonaktif tidak ditarik datanya';
        }

        $earlierReason = $this->earlierReferenceTimeSkipReason();
        $lastPull = $store->lastSuccessfulPullAt($this->kind());

        return $earlierReason !== null && $lastPull !== null && $referenceTime->lessThan($lastPull)
            ? $earlierReason
            : null;
    }

    /**
     * The opt-in to skip a Pull at a Reference Time before the Store's last successful Pull
     * of the kind: the skip reason, or null (the default) to pull it anyway.
     */
    protected function earlierReferenceTimeSkipReason(): ?string
    {
        return null;
    }

    /**
     * The extension point after a successful Pull: it runs inside the transaction that records
     * the Pull, moves the Store's last successful Pull forward and connects a Not Connected
     * Store, so what a kind saves here succeeds or fails with them. Work that must wait until
     * all of it is saved, such as emailing Alerts, goes in DB::afterCommit(). By then the
     * Store's Late Period is already closed when this Pull caught it up, so a kind sees
     * whether the Store is still Late.
     *
     * @param  Store  $store  The Store as it was before this Pull.
     * @param  bool  $wasConnected  The Store was connected before this Pull (a Not Connected Store sends no Alerts).
     */
    protected function afterSuccess(Store $store, Pull $pull, CarbonImmutable $referenceTime, bool $wasConnected): void {}

    public function handle(Store $store, CarbonImmutable $referenceTime): PullResult
    {
        $lock = Cache::lock(self::lockKey($store, $this->kind()), (int) config('monitoring.pulls.lock_seconds'));

        if (! $lock->get()) {
            return new PullResult($store, $this->kind(), $referenceTime, PullOutcome::Locked, error: 'Tarikan lain untuk toko ini sedang berjalan');
        }

        try {
            $store->refresh();
            $skipReason = $this->skipReason($store, $referenceTime);

            if ($skipReason !== null) {
                return new PullResult($store, $this->kind(), $referenceTime, PullOutcome::Skipped, error: $skipReason);
            }

            return $this->pullLocked($store, $referenceTime);
        } finally {
            $lock->release();
        }
    }

    private function pullLocked(Store $store, CarbonImmutable $referenceTime): PullResult
    {
        $firstPull = $store->lastSuccessfulPullAt($this->kind()) === null;
        $recordCount = 0;

        try {
            $recordCount = $this->pull($store, $this->storeSystems->for($store), $referenceTime);
        } catch (Throwable $exception) {
            if (! $exception instanceof StoreSystemException) {
                report($exception);
            }

            $error = $exception instanceof StoreSystemException
                ? $exception->getMessage()
                : 'Tarikan gagal: '.$exception->getMessage();

            $pull = $this->record($store, $referenceTime, PullOutcome::Failed, $recordCount, $error);

            return new PullResult($store, $this->kind(), $referenceTime, PullOutcome::Failed, $recordCount, $error, $firstPull, pull: $pull);
        }

        $wasConnected = $store->status === StoreStatus::Connected;

        [$pull, $becameConnected] = DB::transaction(function () use ($store, $referenceTime, $recordCount, $wasConnected): array {
            $pull = $this->record($store, $referenceTime, PullOutcome::Success, $recordCount);
            $column = $this->kind()->lastSuccessfulPullColumn();

            Store::query()
                ->whereKey($store->id)
                ->where(fn ($query) => $query->whereNull($column)->orWhere($column, '<', $referenceTime))
                ->update([$column => $referenceTime]);

            $becameConnected = Store::query()
                ->whereKey($store->id)
                ->where('status', StoreStatus::NotConnected)
                ->update(['status' => StoreStatus::Connected, 'connected_at' => $referenceTime]) > 0;

            app(CloseCaughtUpLatePeriod::class)->handle($store, $referenceTime);
            $this->afterSuccess($store, $pull, $referenceTime, $wasConnected);

            return [$pull, $becameConnected];
        });

        $store->refresh();

        return new PullResult($store, $this->kind(), $referenceTime, PullOutcome::Success, $recordCount, null, $firstPull, $becameConnected, $pull);
    }

    private function record(Store $store, CarbonImmutable $referenceTime, PullOutcome $outcome, int $recordCount, ?string $error = null): Pull
    {
        return $store->pulls()->create([
            'kind' => $this->kind(),
            'reference_time' => $referenceTime,
            'outcome' => $outcome,
            'error' => $error,
            'record_count' => $recordCount,
        ]);
    }
}
