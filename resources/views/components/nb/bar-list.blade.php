@blaze

{{-- items: list of [label, meta?: string (a caption line under the label), value: number, display?: string, marker?: number (dashed), delta?: number]. max: scale maximum, defaults to the largest value or marker. --}}
@props([
    'label',
    'items' => [],
    'max' => null,
    'format' => 'compact',
    'deltaUnit' => 'percent',
    'categoryLabel' => 'Kategori',
    'valueLabel' => 'Nilai',
    'markerLabel' => 'Rata-rata',
    'empty' => 'Belum ada data',
])

@php
    use App\Support\Chart;
    use App\Support\Format;

    $formatValue = $format instanceof Closure ? $format : fn ($value) => call_user_func([Format::class, $format], $value);
    $items = array_values($items);
    $scale = $max ?? Chart::max(array_column($items, 'value'), array_column($items, 'marker'));
    $hasMarkers = array_filter(array_column($items, 'marker'), fn ($marker) => $marker !== null) !== [];
    $hasDeltas = array_filter(array_column($items, 'delta'), fn ($delta) => $delta !== null) !== [];
@endphp

<figure {{ $attributes->class('min-w-0') }}>
    @if ($items === [])
        <p aria-hidden="true" class="py-6 text-center text-caption text-content-tertiary">{{ $empty }}</p>
    @else
        <div aria-hidden="true" class="grid grid-cols-[fit-content(10rem)_minmax(4rem,1fr)_auto] items-center gap-3 text-body-sm">
            @foreach ($items as $item)
                @php
                    $display = $item['display'] ?? $formatValue($item['value']);
                    $direction = isset($item['delta']) ? Format::deltaDirection($item['delta']) : null;
                @endphp
                @if (isset($item['meta']))
                    <span class="flex min-w-0 flex-col" title="{{ $item['label'] }}: {{ $display }}">
                        <span class="truncate text-content-primary">{{ $item['label'] }}</span>
                        <x-nb.meta class="truncate">{{ $item['meta'] }}</x-nb.meta>
                    </span>
                @else
                    <span class="truncate text-content-primary" title="{{ $item['label'] }}: {{ $display }}">{{ $item['label'] }}</span>
                @endif
                <div class="relative h-3 rounded-full bg-surface-tertiary">
                    <div data-chart-bar class="h-3 rounded-r-base bg-surface-brand" style="width: {{ Chart::percent($item['value'], $scale) }}%"></div>
                    @if (isset($item['marker']))
                        <div data-chart-marker class="absolute -inset-y-0.75 border-l-2 border-dashed border-content-secondary" style="left: {{ Chart::percent($item['marker'], $scale) }}%"></div>
                    @endif
                </div>
                <span class="text-right whitespace-nowrap tabular-nums">
                    <span class="font-bold text-content-primary">{{ $display }}</span>
                    @if ($hasDeltas)
                        <span @class([
                            'inline-block w-14 text-caption',
                            match ($direction?->tone()) {
                                'positive' => 'text-positive-fg',
                                'negative' => 'text-negative-fg',
                                default => 'text-content-secondary',
                            },
                        ])>{{ $direction ? Format::delta($item['delta'], $deltaUnit) : '' }}</span>
                    @endif
                </span>
            @endforeach
        </div>
    @endif

    <div class="sr-only">
        <table>
            <caption>{{ $label }}{{ $items === [] ? ': '.$empty : '' }}</caption>
            @if ($items !== [])
                <thead>
                    <tr>
                        <th scope="col">{{ $categoryLabel }}</th>
                        <th scope="col">{{ $valueLabel }}</th>
                        @if ($hasMarkers)
                            <th scope="col">{{ $markerLabel }}</th>
                        @endif
                        @if ($hasDeltas)
                            <th scope="col">Perubahan</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <th scope="row">{{ $item['label'] }}{{ isset($item['meta']) ? ', '.$item['meta'] : '' }}</th>
                            <td>{{ $item['display'] ?? $formatValue($item['value']) }}</td>
                            @if ($hasMarkers)
                                <td>{{ isset($item['marker']) ? $formatValue($item['marker']) : '' }}</td>
                            @endif
                            @if ($hasDeltas)
                                <td>{{ isset($item['delta']) ? Format::deltaDirection($item['delta'])->label().' '.Format::delta($item['delta'], $deltaUnit, arrow: false) : '' }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>
</figure>
