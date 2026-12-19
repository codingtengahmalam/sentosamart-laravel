@php
    use App\Livewire\Monitoring\Summary\AlertsTab;
    use App\Services\Rules\BusinessDay;
    use App\Support\Format;
    use Illuminate\Support\Facades\Route;
@endphp

<div class="flex flex-col gap-4">
    @if ($alerts === null)
        @include('livewire.monitoring.summary.read-failed')
    @else
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-nb.meta>{{ Format::integer(AlertsTab::LATEST_ALERT_DAYS) }} hari terakhir, semua toko</x-nb.meta>
            @if (Route::has('alerts.index'))
                <a href="{{ route('alerts.index', ['from' => $from, 'to' => $to]) }}" wire:navigate class="rounded-sm text-body font-semibold text-content-brand hover:text-surface-brand-hover focus-ring">Semua alert</a>
            @endif
        </div>

        @if ($alerts === [])
            <x-nb.empty-state icon="bell" title="Belum ada alert" description="Stok habis, penjualan turun dan data telat muncul di sini." />
        @else
            <ul class="flex flex-col">
                @foreach ($alerts as $alert)
                    <li wire:key="latest-alert-{{ $alert->alertId }}" @class(['flex flex-col gap-1.5 py-2.5', 'border-b border-stroke-primary' => ! $loop->last])>
                        <div class="flex items-center justify-between gap-2">
                            <x-nb.badge :tone="$alert->kind->tone()">{{ $alert->kind->label() }}</x-nb.badge>
                            <x-nb.meta>
                                <time datetime="{{ $alert->occurredAt->format(DATE_ATOM) }}">{{ BusinessDay::of($alert->occurredAt) === $to ? Format::time($alert->occurredAt) : Format::date($alert->occurredAt).', '.Format::time($alert->occurredAt) }}</time>
                            </x-nb.meta>
                        </div>
                        <span class="font-medium text-content-primary">{{ $alert->headline() }}, {{ $alert->storeName }}</span>
                        <x-nb.meta>{{ $alert->recipients === '' ? 'Tidak ada penerima' : 'Email ke '.$alert->recipients }}</x-nb.meta>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
