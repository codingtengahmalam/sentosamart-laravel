@props([
    'label' => null,
    'description' => null,
])

<label {{ $attributes->only('class')->class('group inline-flex cursor-pointer items-center gap-2 has-disabled:cursor-not-allowed') }}>
    <span class="flex flex-col">
        <span class="text-label text-content-primary group-has-disabled:text-content-tertiary">{{ $label ?? $slot }}</span>
        @if ($description)
            <span class="text-caption text-content-tertiary">{{ $description }}</span>
        @endif
    </span>

    <input
        type="checkbox"
        role="switch"
        {{ $attributes->except('class')->class('peer sr-only') }}
    />
    <span aria-hidden="true" class="relative h-5.5 w-10 shrink-0 rounded-full bg-surface-tertiary shadow-[inset_0_1px_2px_#0000001a] transition-colors peer-checked:bg-positive-solid peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-stroke-focus peer-disabled:opacity-60 peer-checked:*:translate-x-4.5">
        <span class="absolute top-0.5 left-0.5 size-4.5 rounded-full bg-surface-primary shadow-sm transition-transform"></span>
    </span>
</label>
