@php
    use App\Services\Rules\BusinessDay;
    use App\Support\Format;

    $weekday = Format::weekday($referenceTime);
@endphp

<div class="flex flex-col gap-4">
    @if ($hours === null)
        @include('livewire.monitoring.summary.read-failed')
    @else
        @php
            $hours = collect($hours);
            $firstHour = $hours->first(fn ($row) => $row->netSales !== 0 || ($row->weekdayAverage ?? 0) !== 0)?->hour ?? 0;
            $currentHour = intdiv(BusinessDay::secondsIntoDay($referenceTime), 3600);
            $shownHours = $hours->filter(fn ($row) => $row->hour >= min($firstHour, $currentHour) && $row->hour <= $currentHour)->values();
            $shownHours = $shownHours->contains(fn ($row) => $row->netSales !== 0 || ($row->weekdayAverage ?? 0) !== 0) ? $shownHours : collect();
            $hasAverage = $shownHours->contains(fn ($row) => $row->weekdayAverage !== null);
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-nb.meta>Penjualan per jam hari ini{{ $this->place() ? ' · '.$this->place() : '' }}</x-nb.meta>
            <x-nb.legend :items="array_values(array_filter([
                ['label' => 'Hari ini', 'swatch' => 'brand'],
                ['label' => 'Jam berjalan', 'swatch' => 'striped'],
                $hasAverage ? ['label' => 'Rata-rata '.$weekday, 'swatch' => 'average'] : null,
            ]))" />
        </div>

        <x-nb.bar-chart
            label="Penjualan per jam hari ini"
            :values="$shownHours->pluck('netSales')->all()"
            :labels="$shownHours->map(fn ($row) => sprintf('%02d', $row->hour))->all()"
            :average="$hasAverage ? $shownHours->map(fn ($row) => $row->weekdayAverage ?? 0)->all() : null"
            :average-label="'Rata-rata '.$weekday"
            category-label="Jam"
            value-label="Penjualan"
            format="rupiahShort"
            current
            empty="Belum ada penjualan hari ini"
        />
    @endif
</div>
