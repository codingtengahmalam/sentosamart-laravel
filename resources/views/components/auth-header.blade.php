@props([
    'title',
    'description' => null,
])

<div {{ $attributes->class('flex w-full flex-col gap-1 text-center') }}>
    <h1 class="text-heading-xl tracking-heading text-content-primary">{{ $title }}</h1>
    @if ($description)
        <p class="text-body text-content-secondary">{{ $description }}</p>
    @endif
</div>
