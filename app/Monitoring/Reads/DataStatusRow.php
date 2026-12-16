<?php

namespace App\Monitoring\Reads;

use App\Enums\PullKind;
use App\Enums\StoreDataStatus;
use App\Enums\StoreStatus;
use Carbon\CarbonImmutable;

/**
 * One Store on "Status data toko": its last successful Pull of each kind, its data status and
 * the latest failed Pull that came after the last success of its kind.
 */
final readonly class DataStatusRow
{
    /**
     * @param  CarbonImmutable  $addedAt  When the Store was added ("Toko baru, ditambahkan …").
     * @param  CarbonImmutable|null  $lateSince  The start of a Late Store's open Late Period.
     * @param  CarbonImmutable|null  $lastFailedPullAt  The Reference Time of the latest failed Pull newer than its kind's last success; null when there is none.
     * @param  PullKind|null  $lastFailedPullKind  The kind of that failed Pull.
     * @param  string|null  $lastError  Its error.
     */
    public function __construct(
        public int $storeId,
        public string $storeCode,
        public string $storeName,
        public int $regionId,
        public string $regionName,
        public StoreStatus $storeStatus,
        public StoreDataStatus $status,
        public ?CarbonImmutable $lastSalesPullAt,
        public ?CarbonImmutable $lastStockPullAt,
        public ?CarbonImmutable $lastMembersPullAt,
        public CarbonImmutable $addedAt,
        public ?CarbonImmutable $deactivatedAt,
        public ?CarbonImmutable $lateSince,
        public ?CarbonImmutable $lastFailedPullAt,
        public ?PullKind $lastFailedPullKind,
        public ?string $lastError,
    ) {}

    /**
     * From a record of DataStatus::query(), e.g. while exporting.
     */
    public static function fromRecord(object $record): self
    {
        $instant = fn (?string $value): ?CarbonImmutable => $value === null ? null : CarbonImmutable::parse($value);

        return new self(
            (int) $record->store_id,
            $record->store_code,
            $record->store_name,
            (int) $record->region_id,
            $record->region_name,
            StoreStatus::from($record->store_status),
            StoreDataStatus::from($record->data_status),
            $instant($record->last_sales_pull_at),
            $instant($record->last_stock_pull_at),
            $instant($record->last_members_pull_at),
            CarbonImmutable::parse($record->added_at),
            $instant($record->deactivated_at),
            $instant($record->late_since),
            $instant($record->last_failed_pull_at),
            $record->last_failed_pull_kind === null ? null : PullKind::from($record->last_failed_pull_kind),
            $record->last_error,
        );
    }

    /**
     * The last successful Pull of a kind.
     */
    public function lastSuccessfulPullAt(PullKind $kind): ?CarbonImmutable
    {
        return match ($kind) {
            PullKind::Sales => $this->lastSalesPullAt,
            PullKind::Stock => $this->lastStockPullAt,
            PullKind::Members => $this->lastMembersPullAt,
        };
    }

    /**
     * The age of the Store's data: its oldest last successful Pull across kinds, or null when
     * a kind was never pulled successfully.
     */
    public function oldestLastSuccessfulPullAt(): ?CarbonImmutable
    {
        $oldest = null;

        foreach (PullKind::cases() as $kind) {
            $at = $this->lastSuccessfulPullAt($kind);

            if ($at === null) {
                return null;
            }

            $oldest = $oldest === null || $at->lessThan($oldest) ? $at : $oldest;
        }

        return $oldest;
    }
}
