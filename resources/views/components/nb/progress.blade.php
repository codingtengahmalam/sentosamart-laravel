@blaze

{{-- A determinate progress bar. `value` is a percentage, clamped to 0–100; `label` names it for screen readers. --}}
@props([
    'label',
    'value' => 0,
])

@php
    $percent = max(0, min(100, (float) $value));
@endphp

<div
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuenow="{{ round($percent) }}"
    aria-valuemin="0"
    aria-valuemax="100"
    {{ $attributes->class('h-1.5 overflow-hidden rounded-full bg-surface-tertiary') }}
>
    <div class="h-full rounded-full bg-surface-brand transition-[width]" style="width: {{ $percent }}%"></div>
</div>
