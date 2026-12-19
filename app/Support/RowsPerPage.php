<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The rows-per-page choices of every paged table (App\Livewire\Concerns\PaginatesRows, x-nb.pagination).
 */
final class RowsPerPage
{
    /** The choices offered under a paged table, smallest first. */
    public const array OPTIONS = [10, 25, 50, 100];

    /** Rows per page until the user picks another. */
    public const int DEFAULT = 25;

    /**
     * Whether x-nb.pagination shows under a table: once its rows exceed the smallest page. A table's own
     * row count ("150 produk") is left out then, since the pager already says it.
     *
     * @param  LengthAwarePaginator<array-key, mixed>  $paginator
     */
    public static function showsPager(LengthAwarePaginator $paginator): bool
    {
        return $paginator->lastPage() > 1 || $paginator->total() > min(self::OPTIONS);
    }
}
