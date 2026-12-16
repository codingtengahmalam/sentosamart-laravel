@props([
    'icon' => null,
    'state' => null,
    'type' => 'text',
])

@php
    $errorKey = $attributes->get('name') ?? $attributes->wire('model')->value();
    $invalid = $state === 'error' || ($errorKey && isset($errors) && $errors->has($errorKey));
    $id = $attributes->get('id');
@endphp

<span {{ $attributes->only('class')->class([
    'flex h-10 w-full min-w-0 items-center gap-2 rounded-lg border bg-surface-primary px-3 focus-within-ring has-disabled:bg-surface-tertiary',
    '[&>svg]:size-4 [&>svg]:shrink-0 [&>svg]:text-content-secondary',
    'border-negative-solid' => $invalid,
    'border-positive-solid' => ! $invalid && $state === 'success',
    'border-stroke-primary' => ! $invalid && $state !== 'success',
]) }}>
    @if ($icon)
        <x-nb.icon :name="$icon" :size="16" />
    @endif

    {{ $leading ?? '' }}

    <input
        type="{{ $type }}"
        @if ($invalid) aria-invalid="true" @if ($id) aria-describedby="{{ $id }}-description" @endif @endif
        {{ $attributes->except('class')->class('h-full min-w-0 flex-1 border-0 bg-transparent p-0 text-body text-content-primary outline-none placeholder:text-content-tertiary disabled:cursor-not-allowed disabled:text-content-tertiary') }}
    />

    {{ $trailing ?? '' }}
</span>
