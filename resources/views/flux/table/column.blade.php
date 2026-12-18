{{--
    Flux table column, published and restyled to the Nabita table header (ADR 0001).
    align="end" right-aligns a numeric column with tabular figures.
--}}
@props([
    'direction' => null,
    'sortable' => false,
    'sorted' => false,
    'align' => 'start',
    'sticky' => false,
])

@php
$isEnd = in_array($align, ['end', 'right'], true);

$classes = Flux::classes()
    ->add('border-b border-stroke-primary bg-surface-secondary px-4 py-2.25')
    ->add('text-left text-caption font-semibold text-content-secondary')
    ->add(match($align) {
        'center' => 'group/center-align text-center',
        'end', 'right' => 'group/end-align text-right tabular-nums whitespace-nowrap',
        default => '',
    })
    ->add($sortable ? 'group/sortable' : '')
    ->add($sticky ? 'z-10 first:sticky first:left-0 last:sticky last:right-0' : '')
    ->add('**:data-flux-table-sortable:last:me-0')
    ;
@endphp

<th scope="col" {{ $attributes->class($classes) }} @if ($sorted) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif data-flux-column>
    <?php if ($sortable): ?>
        <div class="flex in-[.group\/center-align]:justify-center in-[.group\/end-align]:justify-end">
            <flux:table.sortable :$sorted :direction="$direction">
                <div>{{ $slot }}</div>
            </flux:table.sortable>
        </div>
    <?php else: ?>
        {{ $slot }}
    <?php endif; ?>
</th>
