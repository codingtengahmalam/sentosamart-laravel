@blaze

{{-- average: one value per bar (a dashed marker over each bar) or one number (a dashed line across the chart). format/axis-format: a Format method name or a Closure. --}}
@props([
    'label',
    'values' => [],
    'labels' => [],
    'average' => null,
    'averageLabel' => 'Rata-rata',
    'categoryLabel' => 'Kategori',
    'valueLabel' => 'Nilai',
    'current' => false,
    'currentLabel' => 'berjalan',
    'format' => 'compact',
    'axisFormat' => 'compact',
    'height' => 220,
    'empty' => 'Belum ada data',
])

@php
    use App\Support\Chart;
    use App\Support\Format;
    use Illuminate\Support\Str;

    $formatter = fn ($format) => $format instanceof Closure ? $format : fn ($value) => call_user_func([Format::class, $format], $value);
    $formatValue = $formatter($format);
    $formatAxis = $formatter($axisFormat);

    $values = array_values($values);
    $averages = is_array($average) ? array_values($average) : [];
    $lineAverage = is_array($average) ? null : $average;
    $axisMax = Chart::niceMax(Chart::max($values, $averages, [$lineAverage]));
    $ticks = Chart::ticks($axisMax);
    $last = count($values) - 1;
@endphp

<figure {{ $attributes->class('flex min-w-0 flex-col gap-2') }}>
    <div aria-hidden="true" class="relative pl-11" style="height: {{ (int) $height }}px">
        <div class="absolute inset-0">
            @foreach ($ticks as $tick)
                <div class="absolute inset-x-0 border-t border-stroke-primary" style="bottom: {{ Chart::percent($tick, $axisMax) }}%">
                    <span class="absolute bottom-0.5 left-0 text-micro text-content-tertiary">{{ $formatAxis($tick) }}</span>
                </div>
            @endforeach

            @if ($lineAverage !== null && $values !== [])
                <div data-chart-average class="absolute right-0 left-11 border-t-2 border-dashed border-content-secondary" style="bottom: {{ Chart::percent($lineAverage, $axisMax) }}%"></div>
            @endif
        </div>

        @if ($values === [])
            <div class="relative flex h-full items-center justify-center text-caption text-content-tertiary">{{ $empty }}</div>
        @else
            <div class="relative flex h-full gap-1">
                @foreach ($values as $index => $value)
                    @php
                        $isCurrent = $current && $index === $last;
                        $barAverage = $averages[$index] ?? null;
                        $title = ($labels[$index] ?? '').': '.$formatValue($value)
                            .($barAverage !== null ? ', '.Str::lower($averageLabel).' '.$formatValue($barAverage) : '')
                            .($isCurrent ? ' ('.$currentLabel.')' : '');
                    @endphp
                    <div title="{{ $title }}" class="relative flex h-full flex-1 items-end justify-center">
                        <div
                            data-chart-bar
                            @class(['w-7/10 max-w-5.5 rounded-t-base', $isCurrent ? 'bg-stripes-brand' : 'bg-surface-brand'])
                            style="height: {{ Chart::percent($value, $axisMax) }}%"
                        ></div>
                        @if ($barAverage !== null)
                            <div data-chart-average class="absolute inset-x-[8%] border-t-2 border-dashed border-content-secondary" style="bottom: {{ Chart::percent($barAverage, $axisMax) }}%"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if ($values !== [] && $labels !== [])
        <div aria-hidden="true" class="flex gap-1 pl-11 text-micro text-content-tertiary">
            @foreach ($values as $index => $value)
                <span @class(['min-w-0 flex-1 text-center whitespace-nowrap', 'max-sm:odd:invisible' => count($values) > 12])>{{ $labels[$index] ?? '' }}</span>
            @endforeach
        </div>
    @endif

    <div class="sr-only">
        <table>
            <caption>{{ $label }}{{ $values === [] ? ': '.$empty : '' }}{{ $lineAverage !== null && $values !== [] ? ', '.Str::lower($averageLabel).' '.$formatValue($lineAverage) : '' }}</caption>
            @if ($values !== [])
                <thead>
                    <tr>
                        <th scope="col">{{ $categoryLabel }}</th>
                        <th scope="col">{{ $valueLabel }}</th>
                        @if ($averages !== [])
                            <th scope="col">{{ $averageLabel }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($values as $index => $value)
                        <tr>
                            <th scope="row">{{ $labels[$index] ?? $index + 1 }}{{ $current && $index === $last ? ' ('.$currentLabel.')' : '' }}</th>
                            <td>{{ $formatValue($value) }}</td>
                            @if ($averages !== [])
                                <td>{{ isset($averages[$index]) ? $formatValue($averages[$index]) : '' }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>
</figure>
