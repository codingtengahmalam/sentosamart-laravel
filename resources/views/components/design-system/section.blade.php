@props([
    'id',
    'title',
    'description' => null,
])

<section id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('scroll-mt-6 flex flex-col gap-4 border-t border-stroke-primary pt-8') }}>
    <header class="flex flex-col gap-1">
        <h2 id="{{ $id }}-title" class="text-heading-xl text-content-primary">{{ $title }}</h2>
        @if ($description)
            <p class="text-body text-content-secondary">{{ $description }}</p>
        @endif
    </header>

    {{ $slot }}
</section>
