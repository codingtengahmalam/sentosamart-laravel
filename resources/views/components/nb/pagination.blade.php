@blaze

@props([
    'paginator',
    'label' => 'Halaman',
    'noun' => 'baris',
])

{{--
    Previous and next for a Livewire paginated list (WithPagination): "1–25 dari 1.234 member · halaman 1 dari 50".
    Renders nothing when everything fits on one page.

    @param \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator
    @param string $label  Accessible name of the nav, e.g. "Halaman member tidak aktif".
    @param string $noun  What the rows are, e.g. "member" or "alert".
--}}
@php
    use App\Support\Format;
@endphp

@if ($paginator->lastPage() > 1)
    <nav aria-label="{{ $label }}" {{ $attributes->class('flex flex-wrap items-center justify-between gap-3') }}>
        <x-nb.meta>
            {{ Format::integer($paginator->firstItem() ?? 0) }}–{{ Format::integer($paginator->lastItem() ?? 0) }} dari {{ Format::integer($paginator->total()) }} {{ $noun }} · halaman {{ Format::integer($paginator->currentPage()) }} dari {{ Format::integer($paginator->lastPage()) }}
        </x-nb.meta>
        <div class="flex items-center gap-2">
            <x-nb.button variant="secondary" size="sm" wire:click="previousPage" :disabled="$paginator->onFirstPage()">Sebelumnya</x-nb.button>
            <x-nb.button variant="secondary" size="sm" wire:click="nextPage" :disabled="! $paginator->hasMorePages()">Berikutnya</x-nb.button>
        </div>
    </nav>
@endif
