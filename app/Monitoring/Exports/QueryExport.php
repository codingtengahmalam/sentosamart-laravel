<?php

namespace App\Monitoring\Exports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Maatwebsite\Excel\Concerns\FromQuery;

/**
 * An export built on its read's query() builder: Laravel Excel walks the query in chunks and
 * each record becomes the read's row object (its fromRecord()) before the columns write it.
 */
abstract class QueryExport extends TableExport implements FromQuery
{
    /**
     * The read's query for the export's filters, with a unique order.
     */
    abstract public function query(): Builder;

    /**
     * A record of the query as the read's row object.
     */
    abstract protected function toRow(object $record): object;

    /**
     * Called by Laravel Excel with each chunk of records.
     *
     * @param  iterable<int, object>  $records
     * @return list<object>
     */
    public function prepareRows(iterable $records): array
    {
        return collect($records)->map(fn (object $record): object => $this->toRow($record))->values()->all();
    }

    public function rows(): LazyCollection
    {
        return $this->query()
            ->lazy(self::chunkSize())
            ->map(fn (object $record): object => $this->toRow($record));
    }

    public function rowCount(): int
    {
        return DB::query()->fromSub($this->query(), 'export_rows')->count();
    }

    private static function chunkSize(): int
    {
        return (int) config('excel.exports.chunk_size', 1000);
    }
}
