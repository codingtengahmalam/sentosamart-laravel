<?php

namespace App\Monitoring\Exports;

use App\Enums\ExportFormat;
use App\Models\Region;
use App\Models\Store;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Columns\Column;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithColumns;

/**
 * The Excel/CSV export of one table read, with the same filters as its screen: the read's own
 * rows, in its order, written through typed columns. Excel goes through Laravel Excel; CSV is
 * streamed by CsvWriter, so it holds any number of rows (ExportAvailability).
 */
abstract class TableExport implements Export, WithColumns
{
    /**
     * The file name without extension: the table, its filter and its dates, e.g.
     * "penjualan-per-toko-jabodetabek-2026-12-01_2026-12-17".
     */
    abstract protected function name(): string;

    /**
     * @return list<ExportColumn>
     */
    abstract public function exportColumns(): array;

    /**
     * Every row, as the read's row objects, in the read's order; walked in chunks.
     *
     * @return LazyCollection<int, object>
     */
    abstract public function rows(): LazyCollection;

    abstract public function rowCount(): int;

    public function fileName(ExportFormat $format): string
    {
        return "{$this->name()}.{$format->value}";
    }

    /**
     * @return list<Column>
     */
    public function columns(): array
    {
        return array_map(fn (ExportColumn $column): Column => $column->excelColumn(), $this->exportColumns());
    }

    /**
     * Joins the parts of a file name, leaving out the empty ones.
     */
    protected static function nameOf(?string ...$parts): string
    {
        return implode('-', array_filter($parts, fn (?string $part): bool => $part !== null && $part !== ''));
    }

    /**
     * The narrowest place a filter covers, for a file name: the Store's or the Region's name
     * as a slug ("sentosa-mart-kemang", "jabodetabek"), or null for every Store.
     */
    protected static function placeOf(?int $regionId, ?int $storeId): ?string
    {
        $name = match (true) {
            $storeId !== null => Store::query()->whereKey($storeId)->value('name'),
            $regionId !== null => Region::query()->whereKey($regionId)->value('name'),
            default => null,
        };

        return $name === null ? null : Str::slug($name);
    }
}
