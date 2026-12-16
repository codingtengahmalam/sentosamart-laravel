@blaze

{{-- rows: list of [label, values: list<number> (parts of the whole), strong?: bool]. series: one name per part; the first is brand, the rest neutral-300. The share of the first part is shown on the right. --}}
@props([
    'label',
    'rows' => [],
    'series' => ['Member', 'Non-member'],
    'categoryLabel' => 'Kategori',
    'empty' => 'Belum ada data',
])

@php
    use App\Support\Chart;
    use App\Support\Format;

    $rows = array_values($rows);
    $shares = array_map(function (array $row): array {
        $values = array_values($row['values'] ?? []);
        $total = array_sum($values);

        return array_map(fn ($value): float => Chart::percent($value, $total), $values);
    }, $rows);
@endphp

<figure {{ $attributes->class('min-w-0') }}>
    @if ($rows === [])
        <p aria-hidden="true" class="py-6 text-center text-caption text-content-tertiary">{{ $empty }}</p>
    @else
        <div aria-hidden="true" class="grid grid-cols-[fit-content(10rem)_minmax(4rem,1fr)_auto] items-center gap-3 text-body-sm">
            @foreach ($rows as $index => $row)
                <span @class(['truncate text-content-primary', 'font-bold' => $row['strong'] ?? false])>{{ $row['label'] }}</span>
                <div class="flex h-4 overflow-hidden rounded-base bg-surface-tertiary" title="{{ $row['label'] }}: {{ collect($shares[$index])->map(fn ($share, $part) => ($series[$part] ?? '').' '.Format::percent($share))->implode(', ') }}">
                    @foreach ($shares[$index] as $part => $share)
                        <div data-chart-segment @class([$part === 0 ? 'bg-surface-brand' : 'bg-neutral-300']) style="width: {{ $share }}%"></div>
                    @endforeach
                </div>
                <span @class(['text-right tabular-nums', 'font-bold' => $row['strong'] ?? false])>{{ Format::percent($shares[$index][0] ?? 0) }}</span>
            @endforeach
        </div>
    @endif

    <div class="sr-only">
        <table>
            <caption>{{ $label }}{{ $rows === [] ? ': '.$empty : '' }}</caption>
            @if ($rows !== [])
                <thead>
                    <tr>
                        <th scope="col">{{ $categoryLabel }}</th>
                        @foreach ($series as $name)
                            <th scope="col">{{ $name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $index => $row)
                        <tr>
                            <th scope="row">{{ $row['label'] }}</th>
                            @foreach ($series as $part => $name)
                                <td>{{ Format::percent($shares[$index][$part] ?? 0) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>
</figure>
