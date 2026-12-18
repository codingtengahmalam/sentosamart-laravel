<?php

namespace App\Livewire\Concerns;

use App\Support\RowsPerPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Pages a page's tables for `x-nb.pagination`. Each table gets its own page name, kept in the URL
 * (`?storesPage=2`), so two tables page independently; the rows per page (`?per=50`) is one choice for
 * the whole page. Rows already read into memory (the sales, stock and member figures are aggregates per
 * Region, Store or Product) are paged with paginateRows(); a page past the end, left over from a filter
 * that shortened the list, shows the last page instead of an empty table.
 */
trait PaginatesRows
{
    use WithPagination;

    #[Url(as: 'per', except: RowsPerPage::DEFAULT)]
    public int|string $perPage = RowsPerPage::DEFAULT;

    /**
     * A new rows-per-page starts every table on its first page.
     */
    public function updatedPerPage(): void
    {
        $this->perPage = $this->rowsPerPage();

        foreach (array_keys($this->paginators) as $pageName) {
            $this->resetPage($pageName);
        }
    }

    /**
     * The rows per page: the user's choice when it is one of the options, otherwise the default (the URL
     * can hold anything).
     */
    public function rowsPerPage(): int
    {
        $perPage = filter_var($this->perPage, FILTER_VALIDATE_INT);

        return in_array($perPage, RowsPerPage::OPTIONS, true) ? $perPage : RowsPerPage::DEFAULT;
    }

    /**
     * One page of rows that are already in memory.
     *
     * @template TRow
     *
     * @param  iterable<array-key, TRow>  $rows
     * @return LengthAwarePaginator<int, TRow>
     */
    protected function paginateRows(iterable $rows, string $pageName = 'page'): LengthAwarePaginator
    {
        $rows = collect($rows)->values();
        $perPage = $this->rowsPerPage();
        $lastPage = max(1, (int) ceil($rows->count() / $perPage));
        $page = min($this->pageNumber($pageName), $lastPage);

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'pageName' => $pageName,
        ]);
    }

    /**
     * The current page number for a page name: 1 when the URL holds anything but a positive integer.
     */
    protected function pageNumber(string $pageName = 'page'): int
    {
        $page = filter_var($this->getPage($pageName), FILTER_VALIDATE_INT);

        return $page === false || $page < 1 ? 1 : $page;
    }
}
