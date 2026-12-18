<?php

namespace App\Support;

/**
 * The rows-per-page choices of every paged table (App\Livewire\Concerns\PaginatesRows, x-nb.pagination).
 */
final class RowsPerPage
{
    /** The choices offered under a paged table, smallest first. */
    public const array OPTIONS = [10, 25, 50, 100];

    /** Rows per page until the user picks another. */
    public const int DEFAULT = 25;
}
