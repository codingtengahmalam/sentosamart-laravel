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
use LogicException;
use Throwable;

/**
 * One Pull of one Store at a Reference Time, shared by the sales, stock and Member Pulls:
 * - a Deactivated Store is never pulled (Skipped, nothing recorded);
 * - it holds a lock per Store and kind, so two Pulls of the same Store and kind never run at
 *   the same time; while another one holds it, this one doesn't run (Locked, nothing recorded);
 * - a failure is recorded as a failed Pull with its error and changes nothing else;
 * - a success is recorded, moves the Store's last successful Pull of the kind forward, and
 *   the first one turns a Not Connected Store into a connected one, which locks its Region.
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
            PullKind::Stock, PullKind::Members => throw new LogicException("The {$kind->value} Pull is not built yet."),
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

    public function handle(Store $store, CarbonImmutable $referenceTime): PullResult
    {
        if ($store->status === StoreStatus::Deactivated) {
            return new PullResult($store, $this->kind(), $referenceTime, PullOutcome::Skipped, error: 'Toko nonaktif tidak ditarik datanya');
        }

        $lock = Cache::lock(self::lockKey($store, $this->kind()), (int) config('monitoring.pulls.lock_seconds'));

        if (! $lock->get()) {
            return new PullResult($store, $this->kind(), $referenceTime, PullOutcome::Locked, error: 'Tarikan lain untuk toko ini sedang berjalan');
        }

        try {
            return $this->pullLocked($store->refresh(), $referenceTime);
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

        [$pull, $becameConnected] = DB::transaction(function () use ($store, $referenceTime, $recordCount): array {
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
