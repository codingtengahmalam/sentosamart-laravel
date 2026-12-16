@blaze

@props([
    'pressed' => null,
])

<button
    type="button"
    @if ($pressed !== null) aria-pressed="{{ $pressed ? 'true' : 'false' }}" @endif
    {{ $attributes->class('relative -ml-px inline-flex h-10 cursor-pointer items-center justify-center gap-2 border border-stroke-primary bg-surface-primary px-3 text-button whitespace-nowrap text-content-primary transition-colors first:ml-0 first:rounded-l-button last:rounded-r-button hover:bg-surface-secondary focus-ring focus-visible:z-10 aria-pressed:z-1 aria-pressed:border-content-primary aria-pressed:bg-content-primary aria-pressed:text-surface-primary disabled:cursor-not-allowed disabled:text-content-tertiary') }}
>{{ $slot }}</button>
