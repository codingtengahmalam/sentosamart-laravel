<?php

namespace App\Monitoring\Reads;

use App\Enums\MemberStatus;
use App\Enums\ReportCoverageKind;
use App\Models\Stockout;
use App\Models\Store;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\MemberActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Report-data builder: everything a Report shows for a Report Coverage over a range of
 * Business Days, for the PDF and Scheduled Reports. It reuses the dashboards' reads, so a
 * Report agrees with them, and keeps Deactivated Stores for their history. No user filter
 * (ADR 0007). Ported from sentosamart-next (lib/monitoring/reports.ts, buildReportData).
 */
class ReportDataBuilder
{
    /** How many products the best and the slowest lists show. */
    public const int PRODUCT_COUNT = 10;

    /** One Report covers at most this many months: 1 January to 31 March is the longest from 1 January. */
    public const int MAX_MONTHS = 3;

    public function __construct(
        private readonly SalesSummary $salesSummary,
        private readonly SalesByRegion $salesByRegion,
        private readonly SalesByStore $salesByStore,
        private readonly SalesByProduct $salesByProduct,
        private readonly CarriedDuringPeriod $carriedDuringPeriod,
        private readonly ExpiringSoon $expiringSoon,
        private readonly LateStores $lateStores,
    ) {}

    /**
     * @param  string  $from  First Business Day (Y-m-d).
     * @param  string  $to  Last Business Day (Y-m-d), included.
     * @param  CarbonImmutable  $generatedAt  The Reference Time the Report is made at.
     * @param  string|null  $generatedBy  Who made it, e.g. the user's name or "Laporan terjadwal".
     *
     * @throws ValidationException when the range is refused (see validateRange()).
     */
    public function handle(ReportCoverage $coverage, string $from, string $to, CarbonImmutable $generatedAt, ?string $generatedBy = null): ReportData
    {
        self::validateRange($from, $to, $generatedAt);

        $period = SalesPeriod::forReport($from, $to, $generatedAt);
        $previous = $period->previous();
        $summary = $this->salesSummary->handle($period, $coverage->regionId(), $coverage->storeId());
        $storeIds = $coverage->storeIds();
        $start = BusinessDay::start($from);
        $end = BusinessDay::start(BusinessDay::addDays($to, 1));

        return new ReportData(
            coverage: $coverage,
            from: $from,
            to: $to,
            previousFrom: $previous['from'],
            previousTo: $previous['to'],
            generatedAt: $generatedAt,
            generatedBy: $generatedBy,
            netSales: $summary->figures->netSales,
            previousNetSales: $summary->comparison?->baseline->netSales ?? 0,
            netSalesChangePercent: $summary->comparison?->netSalesChangePercent(),
            memberNetSales: $summary->figures->memberNetSales,
            memberShare: $summary->figures->memberShare(),
            breakdown: $this->breakdown($coverage, $period, $summary->figures->netSales),
            bestProducts: $this->bestProducts($coverage, $period),
            slowestProducts: $this->slowestProducts($coverage, $period, $storeIds),
            stockoutCount: $this->stockoutCount($storeIds, $start, $end),
            expiringSoon: $this->expiringSoon($coverage, $generatedAt),
            members: $this->members($storeIds, $to),
            lateStores: $this->lateStoresOverlapping($storeIds, $start, $end),
            lateNowCount: count(array_intersect($storeIds, $this->lateStores->currentIdsMissingDataBefore($generatedAt, $end))),
        );
    }

    /**
     * Refuses a Report range that is not real dates, ends before it starts or after the
     * Reference Time's Business Day, or is longer than 3 months: `$to` must come before the
     * same day 3 months after `$from` (1 January to 31 March, 15 September to 14 December).
     *
     * @throws ValidationException
     */
    public static function validateRange(string $from, string $to, CarbonImmutable $referenceTime): void
    {
        $message = match (true) {
            ! BusinessDay::isValid($from) || ! BusinessDay::isValid($to) => ['from', 'Isi tanggal dari dan sampai.'],
            $from > $to => ['to', 'Tanggal dari harus sebelum tanggal sampai.'],
            $to > BusinessDay::of($referenceTime) => ['to', 'Tanggal sampai tidak boleh setelah hari ini.'],
            $to >= BusinessDay::addMonths($from, self::MAX_MONTHS) => ['to', 'Rentang terlalu panjang untuk satu PDF. Persempit jadi 3 bulan atau kurang.'],
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages([$message[0] => $message[1]]);
        }
    }

    /**
     * @return list<ReportBreakdownRow>
     */
    private function breakdown(ReportCoverage $coverage, SalesPeriod $period, int $netSales): array
    {
        $share = fn (int $part): ?float => $netSales === 0 ? null : $part / $netSales;

        return match ($coverage->kind) {
            ReportCoverageKind::AllStores => array_map(
                fn (RegionSalesRow $row): ReportBreakdownRow => new ReportBreakdownRow(
                    $row->regionId,
                    $row->name,
                    $row->storeCount,
                    $row->figures->netSales,
                    $share($row->figures->netSales),
                    $row->comparison?->netSalesChangePercent(),
                ),
                $this->salesByRegion->handle($period),
            ),
            ReportCoverageKind::Region => array_map(
                fn (StoreSalesRow $row): ReportBreakdownRow => new ReportBreakdownRow(
                    $row->storeId,
                    $row->name,
                    1,
                    $row->figures->netSales,
                    $share($row->figures->netSales),
                    $row->comparison?->netSalesChangePercent(),
                ),
                $this->salesByStore->handle($period, $coverage->regionId()),
            ),
            ReportCoverageKind::Store => [],
        };
    }

    /**
     * The products with the most Net Sales over the range, then by code.
     *
     * @return list<ReportProductRow>
     */
    private function bestProducts(ReportCoverage $coverage, SalesPeriod $period): array
    {
        return $this->salesByProduct->query($period, $coverage->regionId(), $coverage->storeId())
            ->where('sums.net_sales', '>', 0)
            ->limit(self::PRODUCT_COUNT)
            ->get()
            ->map(fn (object $record): ReportProductRow => new ReportProductRow(
                (int) $record->product_id,
                $record->product_code,
                $record->product_name,
                (int) $record->net_sales,
                (int) $record->quantity,
            ))
            ->all();
    }

    /**
     * Of the products carried during the range, those with the least Net Sales (zero sellers
     * included), then by code.
     *
     * @param  list<int>  $storeIds
     * @return list<ReportProductRow>
     */
    private function slowestProducts(ReportCoverage $coverage, SalesPeriod $period, array $storeIds): array
    {
        $sold = $this->salesByProduct->query($period, $coverage->regionId(), $coverage->storeId())->reorder();

        return DB::query()
            ->fromSub($this->carriedDuringPeriod->query($storeIds, $period->from, $period->to), 'carried')
            ->join('products', 'products.id', '=', 'carried.product_id')
            ->leftJoinSub($sold, 'sold', 'sold.product_id', '=', 'carried.product_id')
            ->select('products.id', 'products.code', 'products.name')
            ->selectRaw('coalesce(sold.net_sales, 0) as net_sales')
            ->selectRaw('coalesce(sold.quantity, 0) as quantity')
            ->orderBy('net_sales')
            ->orderBy('products.code')
            ->limit(self::PRODUCT_COUNT)
            ->get()
            ->map(fn (object $record): ReportProductRow => new ReportProductRow(
                (int) $record->id,
                $record->code,
                $record->name,
                (int) $record->net_sales,
                (int) $record->quantity,
            ))
            ->all();
    }

    /**
     * Stockouts that started in the range [start, end), each counted where it starts however
     * long it lasts.
     *
     * @param  list<int>  $storeIds
     */
    private function stockoutCount(array $storeIds, CarbonImmutable $start, CarbonImmutable $end): int
    {
        return Stockout::query()
            ->whereIn('store_id', $storeIds)
            ->where('started_at', '>=', $start)
            ->where('started_at', '<', $end)
            ->count();
    }

    /**
     * Expiring Soon products as the Report is made, at the Coverage's active Stores (the stock
     * of a Deactivated Store is no longer pulled), soonest first, then by code.
     *
     * @return list<ReportExpiringProductRow>
     */
    private function expiringSoon(ReportCoverage $coverage, CarbonImmutable $generatedAt): array
    {
        return collect($this->expiringSoon->handle(BusinessDay::of($generatedAt), $coverage->regionId(), $coverage->storeId()))
            ->groupBy('productId')
            ->map(fn (Collection $batches): ReportExpiringProductRow => new ReportExpiringProductRow(
                $batches->first()->productId,
                $batches->first()->productCode,
                $batches->first()->productName,
                $batches->count(),
                $batches->sum('quantity'),
                $batches->pluck('storeId')->unique()->count(),
                $batches->min('expiryDate'),
            ))
            ->sortBy([['earliestExpiry', 'asc'], ['code', 'asc']])
            ->values()
            ->all();
    }

    /**
     * New, Active and Inactive Members of the Coverage's Stores (their Home Store) on the
     * range's last day.
     *
     * @param  list<int>  $storeIds
     */
    private function members(array $storeIds, string $to): MemberCounts
    {
        $counts = MemberActivity::query($to)
            ->whereIn('members.home_store_id', $storeIds)
            ->selectRaw('count(*) filter (where members.status = ?) as new_members', [MemberStatus::New->value])
            ->selectRaw('count(*) filter (where members.status = ?) as active_members', [MemberStatus::Active->value])
            ->selectRaw('count(*) filter (where members.status = ?) as inactive_members', [MemberStatus::Inactive->value])
            ->selectRaw('count(*) as total_members')
            ->first();

        return new MemberCounts(
            (int) $counts->new_members,
            (int) $counts->active_members,
            (int) $counts->inactive_members,
            (int) $counts->total_members,
        );
    }

    /**
     * The Stores with Late Periods overlapping the range [start, end), Deactivated ones
     * included, most Late Periods first, then by code.
     *
     * @param  list<int>  $storeIds
     * @return list<ReportLateStoreRow>
     */
    private function lateStoresOverlapping(array $storeIds, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $latePeriods = $this->lateStores->overlappingQuery($start, $end)
            ->whereIn('store_id', $storeIds)
            ->groupBy('store_id')
            ->selectRaw('store_id, count(*) as late_periods')
            ->toBase()
            ->pluck('late_periods', 'store_id');

        return Store::query()
            ->with('region')
            ->whereIn('id', $latePeriods->keys())
            ->get()
            ->map(fn (Store $store): ReportLateStoreRow => new ReportLateStoreRow(
                $store->id,
                $store->code,
                $store->name,
                $store->region->name,
                (int) $latePeriods[$store->id],
            ))
            ->sort(fn (ReportLateStoreRow $a, ReportLateStoreRow $b): int => [$b->latePeriods, $a->code] <=> [$a->latePeriods, $b->code])
            ->values()
            ->all();
    }
}
