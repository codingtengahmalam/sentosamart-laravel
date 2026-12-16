@php
    use App\Support\Format;

    $now = \Carbon\CarbonImmutable::parse('2026-12-12 16:45:00', 'UTC');

    /**
     * @var list<array{0: string, 1: string}> $examples
     */
    $examples = [
        ['Format::rupiah(21400000)', Format::rupiah(21_400_000)],
        ['Format::rupiah(-78750)', Format::rupiah(-78_750)],
        ['Format::rupiahShort(4820000000)', Format::rupiahShort(4_820_000_000)],
        ['Format::rupiahShort(61800000)', Format::rupiahShort(61_800_000)],
        ['Format::rupiahShort(412000)', Format::rupiahShort(412_000)],
        ['Format::compact(59100)', Format::compact(59_100)],
        ['Format::compact(-1250000)', Format::compact(-1_250_000)],
        ['Format::delta(3.1)', Format::delta(3.1)],
        ['Format::delta(-24)', Format::delta(-24)],
        ['Format::delta(0.9, \'points\')', Format::delta(0.9, 'points')],
        ['Format::delta(0)', Format::delta(0)],
        ['Format::time(16.45 UTC)', Format::time($now)],
        ['Format::date(16.45 UTC)', Format::date($now)],
        ['Format::date(16.45 UTC, long: true)', Format::date($now, long: true)],
    ];
@endphp

<x-design-system.section id="formatting" title="Format angka dan tanggal" description="App\Support\Format: satu formatter untuk Rupiah, angka ringkas, perubahan, jam dan tanggal. Locale id, zona waktu WIB.">
    <div class="overflow-x-auto rounded-lg border border-stroke-primary bg-surface-primary">
        <table class="w-full text-left text-body-sm">
            <thead class="bg-surface-secondary text-caption font-semibold text-content-secondary">
                <tr>
                    <th scope="col" class="px-4 py-2">Pemanggilan</th>
                    <th scope="col" class="px-4 py-2 text-right">Hasil</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stroke-primary">
                @foreach ($examples as [$call, $result])
                    <tr>
                        <td class="px-4 py-3 font-mono text-caption text-content-secondary">{{ $call }}</td>
                        <td class="px-4 py-3 text-right font-medium tabular-nums text-content-primary">{{ $result }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-design-system.section>
