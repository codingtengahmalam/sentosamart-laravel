@blaze

{{-- groups: list of [label, values: list<number> (one per series), meta?: string, tone?: 'negative']. series: one name per value; the first is brand, the second neutral-300. --}}
@props([
    'label',
    'groups' => [],
    'series' => ['Hari ini', 'Rata-rata'],
    'categoryLabel' => 'Kategori',
    'format' => 'compact',
    'height' => 220,
    'empty' => 'Belum ada data',
])

@php
    use App\Support\Chart;
    use App\Support\Format;

    $formatValue = $format instanceof Closure ? $format : fn ($value) => call_user_func([Format::class, $format], $value);
    $groups = array_values($groups);
    $max = Chart::max(...array_map(fn (array $group): array => $group['values'] ?? [], $groups));
    $columns = 'grid-template-columns: repeat('.max(1, count($groups)).', minmax(0, 1fr))';
@endphp

<figure {{ $attributes->class('flex min-w-0 flex-col gap-2') }}>
    @if ($groups === [])
        <div aria-hidden="true" class="flex items-center justify-center border-b border-stroke-primary text-caption text-content-tertiary" style="height: {{ (int) $height }}px">{{ $empty }}</div>
    @else
        <div aria-hidden="true" class="grid items-end gap-2 border-b border-stroke-primary px-2 sm:gap-4" style="{{ $columns }}; height: {{ (int) $height }}px">
            @foreach ($groups as $group)
                <div class="flex h-full items-end justify-center gap-2">
                    @foreach (array_values($group['values'] ?? []) as $index => $value)
                        <div
                            data-chart-bar
                            title="{{ $group['label'] }}, {{ $series[$index] ?? '' }}: {{ $formatValue($value) }}"
                            @class(['w-7 min-w-0 rounded-t-base', $index === 0 ? 'bg-surface-brand' : 'bg-neutral-300'])
                            style="height: {{ Chart::percent($value, $max) }}%"
                        ></div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div aria-hidden="true" class="grid gap-2 px-2 text-center text-body-sm sm:gap-4" style="{{ $columns }}">
            @foreach ($groups as $group)
                <div class="flex min-w-0 flex-col gap-0.5 break-words hyphens-auto">
                    <span class="font-semibold text-content-primary">{{ $group['label'] }}</span>
                    @isset($group['meta'])
                        <span @class([($group['tone'] ?? null) === 'negative' ? 'text-negative-fg' : 'text-content-secondary'])>{{ $group['meta'] }}</span>
                    @endisset
                </div>
            @endforeach
        </div>
    @endif

    <div class="sr-only">
        <table>
            <caption>{{ $label }}{{ $groups === [] ? ': '.$empty : '' }}</caption>
            @if ($groups !== [])
                <thead>
                    <tr>
                        <th scope="col">{{ $categoryLabel }}</th>
                        @foreach ($series as $name)
                            <th scope="col">{{ $name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($groups as $group)
                        <tr>
                            <th scope="row">{{ $group['label'] }}</th>
                            @foreach ($series as $index => $name)
                                <td>{{ isset($group['values'][$index]) ? $formatValue($group['values'][$index]) : '' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>
</figure>
