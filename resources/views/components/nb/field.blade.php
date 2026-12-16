@props([
    'label' => null,
    'for' => null,
    'name' => null,
    'required' => false,
    'help' => null,
    'success' => null,
    'error' => null,
])

@php
    $errorKey = $name ?? $for;
    $message = $error ?? (($errorKey !== null && isset($errors) && $errors->has($errorKey)) ? $errors->first($errorKey) : null);
    $descriptionId = $for !== null ? $for.'-description' : null;
@endphp

<div {{ $attributes->class('flex min-w-0 flex-col gap-1.5') }}>
    @if ($label !== null)
        <label @if ($for) for="{{ $for }}" @endif class="text-label text-content-primary">
            {{ $label }}@if ($required)<span class="text-negative-fg" aria-hidden="true"> *</span><span class="sr-only"> (wajib)</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if ($message !== null)
        <p @if ($descriptionId) id="{{ $descriptionId }}" @endif class="text-caption text-negative-fg" data-field-error>{{ $message }}</p>
    @elseif ($success !== null)
        <p @if ($descriptionId) id="{{ $descriptionId }}" @endif class="text-caption text-positive-fg">{{ $success }}</p>
    @elseif ($help !== null)
        <p @if ($descriptionId) id="{{ $descriptionId }}" @endif class="text-caption text-content-secondary">{{ $help }}</p>
    @endif
</div>
