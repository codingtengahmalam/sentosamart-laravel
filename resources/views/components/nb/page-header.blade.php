@blaze

@props([
    'title',
    'meta' => null,
])

<header {{ $attributes->class('flex flex-wrap items-end justify-between gap-3') }}>
    <div class="flex min-w-0 flex-col gap-1">
        <h1 class="text-heading-xl tracking-heading text-content-primary">{{ $title }}</h1>
        @if ($meta)
            <p class="text-caption text-content-tertiary">{{ $meta }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
