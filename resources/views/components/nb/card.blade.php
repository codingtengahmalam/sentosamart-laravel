@blaze

@props([
    'title' => null,
    'meta' => null,
    'padded' => true,
])

<section {{ $attributes->class([
    'flex min-w-0 flex-col gap-4 rounded-lg border border-stroke-primary bg-surface-primary',
    'p-5' => $padded,
]) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-baseline justify-between gap-3">
            <div class="flex min-w-0 flex-col">
                @if ($title)
                    <h2 class="text-heading-md text-content-primary">{{ $title }}</h2>
                @endif
                @if ($meta)
                    <x-nb.meta>{{ $meta }}</x-nb.meta>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    {{ $slot }}
</section>
