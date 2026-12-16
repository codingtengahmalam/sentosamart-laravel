@props([
    'state' => null,
])

@php
    $errorKey = $attributes->get('name') ?? $attributes->wire('model')->value();
    $invalid = $state === 'error' || ($errorKey && isset($errors) && $errors->has($errorKey));
    $id = $attributes->get('id');
@endphp

<span {{ $attributes->only('class')->class([
    'relative flex h-10 w-full min-w-0 items-center rounded-lg border bg-surface-primary focus-within-ring has-disabled:bg-surface-tertiary',
    'border-negative-solid' => $invalid,
    'border-positive-solid' => ! $invalid && $state === 'success',
    'border-stroke-primary' => ! $invalid && $state !== 'success',
]) }}>
    <select
        @if ($invalid) aria-invalid="true" @if ($id) aria-describedby="{{ $id }}-description" @endif @endif
        {{ $attributes->except('class')->class('h-full w-full min-w-0 cursor-pointer appearance-none truncate rounded-lg border-0 bg-transparent py-0 pr-9 pl-3 text-body text-content-primary outline-none disabled:cursor-not-allowed disabled:text-content-tertiary') }}
    >
        {{ $slot }}
    </select>

    <x-nb.icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 text-content-secondary" />
</span>
