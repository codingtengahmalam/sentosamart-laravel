@props([
    'state' => null,
    'size' => 'md',
])

{{--
    size: md (40px, the form fields) or sm (32px, beside sm buttons, e.g. the rows per page of x-nb.pagination).
--}}

@php
    $errorKey = $attributes->get('name') ?? $attributes->wire('model')->value();
    $invalid = $state === 'error' || ($errorKey && isset($errors) && $errors->has($errorKey));
    $id = $attributes->get('id');
    $hasWidth = preg_match('/(^|\s)(max-|min-)?w-/', (string) $attributes->get('class')) === 1;
@endphp

<span {{ $attributes->only('class')->class([
    'relative flex min-w-0 items-center border bg-surface-primary focus-within-ring has-disabled:bg-surface-tertiary',
    'w-full' => ! $hasWidth,
    $size === 'sm' ? 'h-8 rounded-md' : 'h-10 rounded-lg',
    'border-negative-solid' => $invalid,
    'border-positive-solid' => ! $invalid && $state === 'success',
    'border-stroke-primary' => ! $invalid && $state !== 'success',
]) }}>
    <select
        @if ($invalid) aria-invalid="true" @if ($id) aria-describedby="{{ $id }}-description" @endif @endif
        {{ $attributes->except('class')->class([
            'h-full w-full min-w-0 cursor-pointer appearance-none truncate border-0 bg-transparent py-0 text-content-primary outline-none disabled:cursor-not-allowed disabled:text-content-tertiary',
            $size === 'sm' ? 'rounded-md pr-8 pl-2.5 text-body-sm tabular-nums' : 'rounded-lg pr-9 pl-3 text-body',
        ]) }}
    >
        {{ $slot }}
    </select>

    <x-nb.icon name="chevron-down" :size="16" @class(['pointer-events-none absolute text-content-secondary', $size === 'sm' ? 'right-2.5' : 'right-3']) />
</span>
