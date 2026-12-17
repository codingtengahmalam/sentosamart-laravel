<?php

namespace App\Enums;

use App\Monitoring\Exports\AlertHistoryExport;
use App\Monitoring\Exports\DataStatusExport;
use App\Monitoring\Exports\ExpiringSoonExport;
use App\Monitoring\Exports\InactiveMembersExport;
use App\Monitoring\Exports\MembersByHomeStoreExport;
use App\Monitoring\Exports\MemberShareExport;
use App\Monitoring\Exports\ReportDeliveryHistoryExport;
use App\Monitoring\Exports\SalesByProductExport;
use App\Monitoring\Exports\SalesByRegionExport;
use App\Monitoring\Exports\SalesByStoreExport;
use App\Monitoring\Exports\StockLevelsExport;
use App\Monitoring\Exports\StockoutsPerMonthExport;
use App\Monitoring\Exports\TableExport;
use App\Monitoring\Reads\SalesPeriod;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/**
 * The tables that can be downloaded, by their slug in the download URL
 * (route `exports.download`), with the query-string filters each takes, the same as its
 * screen's:
 * - `region`, `store`: a Region or Store id (every table but sales by Region, the Alerts and Status data toko);
 * - `from`, `to`: Business Days (Y-m-d), both included; today when left out (sales, Member
 *   Share, Alerts);
 * - `from_month`, `to_month`: months (Y-m), the current one when left out, and `per`
 *   (`toko` or `wilayah`) for Stockouts per month;
 * - `search` for the Inactive Member list, `kind` (an AlertKind value) for the Alerts;
 * - `status` (a StoreDataStatus value) for Status data toko, as of now;
 * - none for the Report Delivery history, which only the BI Lead may download (ability()).
 */
enum ExportTable: string
{
    case SalesByRegion = 'penjualan-per-wilayah';
    case SalesByStore = 'penjualan-per-toko';
    case SalesByProduct = 'penjualan-per-produk';
    case StockLevels = 'level-stok';
    case ExpiringSoon = 'kedaluwarsa';
    case StockoutsPerMonth = 'stockout-per-bulan';
    case MembersByHomeStore = 'member-per-toko';
    case MemberShare = 'porsi-member';
    case InactiveMembers = 'member-tidak-aktif';
    case AlertHistory = 'alert';
    case DataStatus = 'status-data-toko';
    case ReportDeliveries = 'riwayat-pengiriman';

    /**
     * The ability a user needs to download the table besides `export`, as its screen needs:
     * `view-report-deliveries` for the Report Delivery history, none for the others.
     */
    public function ability(): ?string
    {
        return match ($this) {
            self::ReportDeliveries => 'view-report-deliveries',
            default => null,
        };
    }

    /**
     * Validation rules of the table's filters.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $location = [
            'region' => ['nullable', 'integer', Rule::exists('regions', 'id')],
            'store' => ['nullable', 'integer', Rule::exists('stores', 'id')],
        ];
        $days = [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];

        return match ($this) {
            self::SalesByRegion => $days,
            self::SalesByStore, self::SalesByProduct, self::MemberShare => [...$location, ...$days],
            self::StockLevels, self::ExpiringSoon, self::MembersByHomeStore => $location,
            self::StockoutsPerMonth => [
                ...$location,
                'from_month' => ['nullable', 'date_format:Y-m'],
                'to_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:from_month'],
                'per' => ['nullable', Rule::in(['toko', 'wilayah'])],
            ],
            self::InactiveMembers => [...$location, 'search' => ['nullable', 'string', 'max:100']],
            self::AlertHistory => [...$days, 'kind' => ['nullable', Rule::enum(AlertKind::class)]],
            self::DataStatus => ['status' => ['nullable', Rule::enum(StoreDataStatus::class)]],
            self::ReportDeliveries => [],
        };
    }

    /**
     * The table's export for validated filters, seen at a Reference Time ("today").
     *
     * @param  array<string, mixed>  $filters  Validated by rules().
     */
    public function export(array $filters, CarbonImmutable $referenceTime): TableExport
    {
        $today = BusinessDay::of($referenceTime);
        $regionId = isset($filters['region']) ? (int) $filters['region'] : null;
        $storeId = isset($filters['store']) ? (int) $filters['store'] : null;
        $from = $filters['from'] ?? $filters['to'] ?? $today;
        $to = $filters['to'] ?? $filters['from'] ?? $today;
        $period = isset($filters['from']) || isset($filters['to'])
            ? SalesPeriod::between($from, $to, $referenceTime)
            : SalesPeriod::today($referenceTime);
        $month = substr($today, 0, 7);

        return match ($this) {
            self::SalesByRegion => new SalesByRegionExport($period),
            self::SalesByStore => new SalesByStoreExport($period, $regionId, $storeId),
            self::SalesByProduct => new SalesByProductExport($period, $regionId, $storeId),
            self::StockLevels => new StockLevelsExport($regionId, $storeId, $today),
            self::ExpiringSoon => new ExpiringSoonExport($today, $regionId, $storeId),
            self::StockoutsPerMonth => new StockoutsPerMonthExport(
                $filters['from_month'] ?? $month,
                $filters['to_month'] ?? $filters['from_month'] ?? $month,
                $regionId,
                $storeId,
                perRegion: ($filters['per'] ?? 'toko') === 'wilayah',
            ),
            self::MembersByHomeStore => new MembersByHomeStoreExport($today, $regionId, $storeId),
            self::MemberShare => new MemberShareExport($from, $to, $regionId, $storeId),
            self::InactiveMembers => new InactiveMembersExport($today, $regionId, $storeId, $filters['search'] ?? null),
            self::AlertHistory => new AlertHistoryExport($from, $to, isset($filters['kind']) ? AlertKind::from($filters['kind']) : null),
            self::DataStatus => new DataStatusExport($referenceTime, isset($filters['status']) ? StoreDataStatus::from($filters['status']) : null),
            self::ReportDeliveries => new ReportDeliveryHistoryExport($referenceTime),
        };
    }
}
