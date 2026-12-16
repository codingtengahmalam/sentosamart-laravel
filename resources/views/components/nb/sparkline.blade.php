@blaze

{{-- Mini bars at brand 35% opacity, scaled to the largest value. current: the final bar is striped as still coming in. --}}
@props([
    'label',
    'values' => [],
    'labels' => [],
    'current' => false,
    'currentLabel' => 'berjalan',
    'format' => 'compact',
])

@php
    use App\Support\Chart;
    use App\Support\Format;

    $formatValue = $format instanceof Closure ? $format : fn ($value) => call_user_func([Format::class, $format], $value);
    $values = array_values($values);
    $max = Chart::max($values);
    $last = count($values) - 1;
    $points = collect($values)->map(fn ($value, $index) => trim(($labels[$index] ?? '').' '.$formatValue($value)).($current && $index === $last ? ' ('.$currentLabel.')' : ''));
@endphp

<div {{ $attributes->class('flex h-8 items-end gap-0.5') }}>
    @foreach ($values as $index => $value)
        <div
            aria-hidden="true"
            data-chart-bar
            title="{{ $points[$index] }}"
            @class([
                'flex-1 rounded-t-sm',
                $current && $index === $last ? 'bg-stripes-brand' : 'bg-surface-brand opacity-35',
            ])
            style="height: {{ Chart::percent($value, $max) }}%"
        ></div>
    @endforeach
    <span class="sr-only">{{ $label }}: {{ $values === [] ? 'belum ada data' : $points->implode(', ') }}</span>
</div>
