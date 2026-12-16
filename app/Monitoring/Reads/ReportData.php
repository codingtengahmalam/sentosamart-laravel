<?php

namespace App\Monitoring\Reads;

use Carbon\CarbonImmutable;

/**
 * Everything a Report (glossary) shows, for a Report Coverage over a range of Business Days:
 * the PDF and the Scheduled Report email render it without queries. Built by
 * ReportDataBuilder.
 */
final readonly class ReportData
{
    /**
     * @param  string  $from  First Business Day of the range (Y-m-d).
     * @param  string  $to  Last Business Day of the range (Y-m-d), included.
     * @param  string  $previousFrom  First Business Day of the previous period of the same length (Y-m-d).
     * @param  string  $previousTo  Its last Business Day (Y-m-d): the day before `$from`.
     * @param  CarbonImmutable  $generatedAt  "Dibuat": the Reference Time the Report was made at.
     * @param  string|null  $generatedBy  Who made it, e.g. the user's name or "Laporan terjadwal".
     * @param  int  $netSales  "Total penjualan" over the range, whole Rupiah.
     * @param  int  $previousNetSales  Over the previous period, whole Rupiah.
     * @param  float|null  $netSalesChangePercent  Against the previous period, in percent (2.6 = ▲ 2,6%); null when that had no Net Sales.
     * @param  int  $memberNetSales  Net Sales of Member Sales over the range, whole Rupiah.
     * @param  float|null  $memberShare  "Porsi penjualan member": Member Sales ÷ Net Sales (0.414 = 41,4%); null without Net Sales.
     * @param  list<ReportBreakdownRow>  $breakdown  Per Region for every Store, per Store for one Region, empty for one Store; by Net Sales, largest first.
     * @param  list<ReportProductRow>  $bestProducts  "10 produk terlaris": the 10 products with the most Net Sales, then by code.
     * @param  list<ReportProductRow>  $slowestProducts  "10 produk paling sepi": the 10 carried during the range with the least Net Sales (zero sellers included), then by code.
     * @param  int  $stockoutCount  "Kejadian stockout": Stockouts that started in the range.
     * @param  list<ReportExpiringProductRow>  $expiringSoon  Expiring Soon products as the Report is made (stock is known only as of the last stock Pull), soonest first.
     * @param  MemberCounts  $members  New, Active and Inactive Members on the range's last day.
     * @param  list<ReportLateStoreRow>  $lateStores  "Toko dengan data telat": Stores with a Late Period overlapping the range, most Late Periods first, then by code.
     * @param  int  $lateNowCount  Stores Late as the Report is made with data missing from the range ("3 toko datanya telat saat laporan dibuat"): its figures are incomplete.
     */
    public function __construct(
        public ReportCoverage $coverage,
        public string $from,
        public string $to,
        public string $previousFrom,
        public string $previousTo,
        public CarbonImmutable $generatedAt,
        public ?string $generatedBy,
        public int $netSales,
        public int $previousNetSales,
        public ?float $netSalesChangePercent,
        public int $memberNetSales,
        public ?float $memberShare,
        public array $breakdown,
        public array $bestProducts,
        public array $slowestProducts,
        public int $stockoutCount,
        public array $expiringSoon,
        public MemberCounts $members,
        public array $lateStores,
        public int $lateNowCount,
    ) {}

    /**
     * Expiring Soon Batches across the Coverage ("312 batch kedaluwarsa ≤ 7 hari").
     */
    public function expiringSoonBatchCount(): int
    {
        return array_sum(array_map(fn (ReportExpiringProductRow $product): int => $product->batches, $this->expiringSoon));
    }
}
