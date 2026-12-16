<?php

namespace App\Monitoring\Actions;

use App\Enums\PullKind;
use App\Models\Member;
use App\Models\Pull;
use App\Models\Store;
use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemException;
use Carbon\CarbonImmutable;

/**
 * Pulls a Store's Members at a Reference Time: every Member the first time, then those added
 * or changed since the Store's last successful Member Pull. Members are upserted by card
 * number (one card is one Member at every Store), in the same transaction as the Pull record.
 * A Member whose Home Store code is unknown fails the Pull and nothing is saved.
 *
 * A Member Pull at a Reference Time before the Store's last successful one is skipped, so an
 * older picture never overwrites a newer one. Ported from sentosamart-next
 * (lib/monitoring/pulls.ts, pullMembers).
 */
class PullMembers extends PullFromStoreSystem
{
    /** Members per upsert statement. */
    private const int UPSERT_BATCH = 1000;

    /**
     * The Members the current Pull received, by card number, kept between pull() and
     * afterSuccess() of one handle() call.
     *
     * @var array<string, array{card_no: string, name: string, phone: string, join_date: string, home_store_id: int}>
     */
    private array $received = [];

    public function kind(): PullKind
    {
        return PullKind::Members;
    }

    protected function skipReason(Store $store, CarbonImmutable $referenceTime): ?string
    {
        $lastPull = $store->lastSuccessfulPullAt(PullKind::Members);

        return parent::skipReason($store, $referenceTime)
            ?? ($lastPull !== null && $referenceTime->lessThan($lastPull)
                ? 'Waktu acuan lebih awal dari tarikan member terakhir toko ini'
                : null);
    }

    protected function pull(Store $store, StoreSystem $storeSystem, CarbonImmutable $referenceTime): int
    {
        $this->received = [];
        $members = $storeSystem->members($store->lastSuccessfulPullAt(PullKind::Members), $referenceTime);
        $storeIds = Store::query()->pluck('id', 'code')->all();
        $received = [];

        foreach ($members as $member) {
            // A card number sent twice keeps its last record.
            $received[$member->cardNo] = [
                'card_no' => $member->cardNo,
                'name' => $member->name,
                'phone' => $member->phone,
                'join_date' => $member->joinDate,
                'home_store_id' => $storeIds[$member->homeStoreCode]
                    ?? throw new StoreSystemException("Kode toko tidak dikenal: {$member->homeStoreCode}"),
            ];
        }

        $this->received = $received;

        return count($members);
    }

    protected function afterSuccess(Store $store, Pull $pull, CarbonImmutable $referenceTime, bool $wasConnected): void
    {
        $pulledAt = $referenceTime->format('Y-m-d H:i:sP');
        $rows = array_map(fn (array $member): array => [...$member, 'pulled_at' => $pulledAt], array_values($this->received));
        $this->received = [];

        foreach (array_chunk($rows, self::UPSERT_BATCH) as $batch) {
            Member::query()->upsert(
                $batch,
                uniqueBy: ['card_no'],
                update: ['name', 'phone', 'join_date', 'home_store_id', 'pulled_at'],
            );
        }
    }
}
