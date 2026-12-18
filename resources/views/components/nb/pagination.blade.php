@blaze

@props([
    'paginator',
    'label' => 'Halaman',
    'noun' => 'baris',
    'perPageOptions' => App\Support\RowsPerPage::OPTIONS,
    'perPageModel' => 'perPage',
])

{{--
    Under a paged table (App\Livewire\Concerns\PaginatesRows): "1–25 dari 1.234 member · halaman 1 dari 50",
    a rows-per-page select, and previous and next. Pages the paginator's own page name, so several tables
    on one page each page on their own.
    Renders nothing when the rows fit in the smallest page size; the previous and next buttons only when
    there is more than one page.

    @param \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator
    @param string $label  Accessible name of the nav, e.g. "Halaman member tidak aktif".
    @param string $noun  What the rows are, e.g. "member" or "alert".
    @param list<int> $perPageOptions  The rows-per-page choices; an empty list hides the select.
    @param string $perPageModel  The Livewire property the select is bound to.
--}}
@php
    use App\Support\Format;

    $pageName = $paginator->getPageName();
    $showsPerPage = $perPageOptions !== [];
    $smallestPage = $showsPerPage ? min($perPageOptions) : $paginator->perPage();
    $selectId = 'per-page-'.$pageName;
@endphp

@if ($paginator->lastPage() > 1 || ($showsPerPage && $paginator->total() > $smallestPage))
    <nav aria-label="{{ $label }}" {{ $attributes->class('flex flex-wrap items-center justify-between gap-3') }}>
        <x-nb.meta>
            {{ Format::integer($paginator->firstItem() ?? 0) }}–{{ Format::integer($paginator->lastItem() ?? 0) }} dari {{ Format::integer($paginator->total()) }} {{ $noun }} · halaman {{ Format::integer($paginator->currentPage()) }} dari {{ Format::integer($paginator->lastPage()) }}
        </x-nb.meta>
        <div class="flex flex-wrap items-center gap-2">
            @if ($showsPerPage)
                <label for="{{ $selectId }}" class="text-caption text-content-tertiary">Baris per halaman</label>
                <x-nb.select id="{{ $selectId }}" wire:model.live="{{ $perPageModel }}" class="h-8 w-20">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($option === $paginator->perPage())>{{ $option }}</option>
                    @endforeach
                </x-nb.select>
            @endif
            @if ($paginator->lastPage() > 1)
                <x-nb.button variant="secondary" size="sm" wire:click="previousPage('{{ $pageName }}')" :disabled="$paginator->onFirstPage()">Sebelumnya</x-nb.button>
                <x-nb.button variant="secondary" size="sm" wire:click="nextPage('{{ $pageName }}')" :disabled="! $paginator->hasMorePages()">Berikutnya</x-nb.button>
            @endif
        </div>
    </nav>
@endif
