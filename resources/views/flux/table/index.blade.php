{{--
    Flux table, published (Flux 2.22) and restyled to the Nabita table (ADR 0001).

    Nabita additions to Flux's props:
    - caption: accessible name. Also makes the scroll area a focusable region, so keyboard users can scroll wide tables.
    - min-width: the table's minimum width in px; narrower screens scroll it horizontally.
    The default is framed (border, radius, surface). With bleed, it sits frameless inside an x-nb.card.
--}}
@props([
    'paginate' => null,
    'bleed' => false,
    'caption' => null,
    'minWidth' => null,
])

@php
$classes = Flux::classes()
    ->add('w-full border-separate border-spacing-0 isolate')
    ->add('text-body-sm text-content-primary')
    ->add($bleed ? [
        '[&_[data-flux-column]:first-child]:ps-[var(--flux-bleed,1.25rem)]',
        '[&_[data-flux-cell]:first-child]:ps-[var(--flux-bleed,1.25rem)]',
        '[&_[data-flux-column]:last-child]:pe-[var(--flux-bleed,1.25rem)]',
        '[&_[data-flux-cell]:last-child]:pe-[var(--flux-bleed,1.25rem)]',
    ] : '')
    ;

$containerClasses = Flux::classes()
    ->add('flex min-w-0 flex-col')
    ->add($bleed
        ? '-mx-[var(--flux-bleed,1.25rem)]'
        : 'overflow-hidden rounded-lg border border-stroke-primary bg-surface-primary')
    ->add($attributes->pluck('container:class'))
    ;
@endphp

<div class="{{ $containerClasses }}" @if ($bleed) data-flux-table-bleed @endif>
    {{ $header ?? '' }}

    <ui-table-scroll-area
        class="overflow-auto focus-ring"
        @if ($caption) role="region" aria-label="{{ $caption }}" tabindex="0" @endif
    >
        <table
            {{ $attributes->class($classes) }}
            @if ($minWidth) style="min-width: {{ (int) $minWidth }}px" @endif
            data-flux-table
        >
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif

            {{ $slot }}
        </table>
    </ui-table-scroll-area>

    @isset($footer)
        <div @class([
            'text-caption text-content-tertiary',
            'border-t border-stroke-primary px-4 py-3' => ! $bleed,
            'px-[var(--flux-bleed,1.25rem)] pt-3' => $bleed,
        ])>{{ $footer }}</div>
    @endisset

    <?php if ($paginate): ?>
        <?php $paginationAttributes = Flux::attributesAfter('pagination:', $attributes, [
            'paginator' => $paginate,
            'class' => Flux::classes()
                ->add('shrink-0')
                ->add($bleed ? 'px-[var(--flux-bleed,1.25rem)]' : 'border-t border-stroke-primary px-4'),
        ]); ?>
        <flux:pagination :attributes="$paginationAttributes" />
    <?php endif; ?>
</div>
