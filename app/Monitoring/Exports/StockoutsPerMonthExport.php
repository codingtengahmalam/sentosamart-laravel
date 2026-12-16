<?php

namespace App\Monitoring\Exports;

use App\Monitoring\Reads\StockoutCountRow;
use App\Monitoring\Reads\StockoutsPerMonth;
use App\Monitoring\Reads\StockoutsPerMonthData;
use App\Monitoring\Rules\BusinessDay;
use App\Support\Format;
use Illuminate\Support\LazyCollection;
use Maatwebsite\Excel\Concerns\FromArray;

/**
 * Stockouts per month, per Store or per Region (StockoutsPerMonth), one column per month. The
 * read counts per month in PHP and has at most one row per Store, so it is written from its
 * rows rather than from a query.
 */
class StockoutsPerMonthExport extends TableExport implements FromArray
{
    private ?StockoutsPerMonthData $data = null;

    /**
     * @param  string  $fromMonth  First month (Y-m).
     * @param  string|null  $toMonth  Last month (Y-m); defaults to `$fromMonth`.
     * @param  bool  $perRegion  One row per Region instead of per Store.
     */
    public function __construct(
        public readonly string $fromMonth,
        public readonly ?string $toMonth = null,
        public readonly ?int $regionId = null,
        public readonly ?int $storeId = null,
        public readonly bool $perRegion = false,
    ) {}

    /**
     * @return list<StockoutCountRow>
     */
    public function array(): array
    {
        $data = $this->data();

        return $this->perRegion ? $data->regions : $data->stores;
    }

    public function rows(): LazyCollection
    {
        return LazyCollection::make($this->array());
    }

    public function rowCount(): int
    {
        return count($this->array());
    }

    protected function name(): string
    {
        return self::nameOf(
            $this->perRegion ? 'stockout-per-bulan-per-wilayah' : 'stockout-per-bulan-per-toko',
            self::placeOf($this->regionId, $this->storeId),
            $this->fromMonth.'_'.($this->toMonth ?? $this->fromMonth),
        );
    }

    public function exportColumns(): array
    {
        $months = array_map(
            fn (string $month): ExportColumn => ExportColumn::integer(
                Format::month(BusinessDay::start("{$month}-01")),
                fn (StockoutCountRow $row): int => $row->counts[$month],
            ),
            $this->data()->months,
        );
        $place = $this->perRegion
            ? [ExportColumn::text('Wilayah', fn (StockoutCountRow $row): string => $row->name)]
            : [
                ExportColumn::text('Toko', fn (StockoutCountRow $row): string => $row->name),
                ExportColumn::text('Kode toko', fn (StockoutCountRow $row): ?string => $row->code),
                ExportColumn::text('Wilayah', fn (StockoutCountRow $row): ?string => $row->regionName),
            ];

        return [
            ...$place,
            ...$months,
            ExportColumn::integer('Total', fn (StockoutCountRow $row): int => $row->total),
        ];
    }

    private function data(): StockoutsPerMonthData
    {
        return $this->data ??= app(StockoutsPerMonth::class)->handle($this->fromMonth, $this->toMonth, $this->regionId, $this->storeId);
    }
}
