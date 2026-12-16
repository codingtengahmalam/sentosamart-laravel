@props([
    'name',
    'title',
    'description' => null,
])

@php
    $titleId = 'modal-'.\Illuminate\Support\Str::slug($name).'-title';
@endphp

{{-- Wraps Flux's modal (focus trap, Escape and backdrop close) with Nabita styling. --}}
<flux:modal
    :name="$name"
    variant="bare"
    {{ $attributes->class('w-[calc(100%-3rem)] max-w-110 rounded-xl bg-surface-primary! p-6 text-body text-content-primary shadow-xl backdrop:bg-surface-overlay!') }}
>
    <div
        class="flex flex-col gap-4"
        x-init="$el.closest('dialog')?.setAttribute('aria-labelledby', @js($titleId))"
    >
        <div class="flex flex-col gap-1">
            <h2 id="{{ $titleId }}" class="text-heading-md text-content-primary">{{ $title }}</h2>
            @if ($description)
                <p class="text-body text-content-secondary">{{ $description }}</p>
            @endif
        </div>

        {{ $slot }}

        @isset($footer)
            <div class="flex flex-wrap justify-end gap-2">{{ $footer }}</div>
        @endisset
    </div>
</flux:modal>
