@blaze

{{-- items: list of [label, swatch: brand|muted|striped|average|positive|warning]. --}}
@props([
    'items' => [],
])

<ul {{ $attributes->class('flex flex-wrap gap-x-4 gap-y-1 text-caption text-content-secondary') }}>
    @foreach ($items as $item)
        <li class="flex items-center gap-2">
            @if (($item['swatch'] ?? 'brand') === 'average')
                <span aria-hidden="true" class="w-3 border-t-2 border-dashed border-content-secondary"></span>
            @else
                <span aria-hidden="true" @class([
                    'size-2.5 shrink-0 rounded-sm',
                    match ($item['swatch'] ?? 'brand') {
                        'muted' => 'bg-neutral-300',
                        'striped' => 'bg-stripes-brand',
                        'positive' => 'bg-positive-solid',
                        'warning' => 'bg-warning-solid',
                        default => 'bg-surface-brand',
                    },
                ])></span>
            @endif
            {{ $item['label'] }}
        </li>
    @endforeach
</ul>
