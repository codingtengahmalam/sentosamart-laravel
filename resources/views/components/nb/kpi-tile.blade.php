@blaze

@props([
    'label',
    'value',
    'delta' => null,
    'unit' => 'percent',
    'comparison' => null,
    'tone' => null,
])

@php
    use App\Support\Format;

    $direction = $delta === null ? null : Format::deltaDirection($delta);
    $arrow = $direction?->arrow();
    $amount = $delta === null ? null : Format::delta($delta, $unit, arrow: false);
@endphp

<div {{ $attributes->class('flex min-w-0 flex-col gap-2 rounded-lg border border-stroke-primary bg-surface-primary p-4') }}>
    <span class="text-body-sm font-medium text-content-secondary">{{ $label }}</span>
    <span @class([
        'text-heading-xl tracking-heading tabular-nums',
        match ($tone) {
            'negative' => 'text-negative-fg',
            'warning' => 'text-warning-fg',
            'positive' => 'text-positive-fg',
            'brand' => 'text-content-brand',
            default => 'text-content-primary',
        },
    ])>{{ $value }}</span>

    @if ($direction)
        <span
            data-kpi-delta
            data-tone="{{ $direction->tone() }}"
            @class([
                'text-caption font-medium',
                match ($direction->tone()) {
                    'positive' => 'text-positive-fg',
                    'negative' => 'text-negative-fg',
                    default => 'text-content-secondary',
                },
            ])
        >
            @if ($arrow)<span aria-hidden="true">{{ $arrow }}</span> @endif<span class="sr-only">{{ $direction->label() }} </span>{{ $amount }}
            @if ($comparison)
                <span class="font-normal text-content-tertiary">{{ $comparison }}</span>
            @endif
        </span>
    @endif

    @isset($sparkline)
        <div {{ $sparkline->attributes->class('mt-1') }}>{{ $sparkline }}</div>
    @endisset
</div>
