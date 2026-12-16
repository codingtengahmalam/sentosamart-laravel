@props([
    'label' => null,
    'description' => null,
])

<label {{ $attributes->only('class')->class('group inline-flex cursor-pointer items-start gap-2 has-disabled:cursor-not-allowed') }}>
    <input
        type="radio"
        {{ $attributes->except('class')->class('mt-0.5 size-4 shrink-0 cursor-pointer appearance-none rounded-full border-[1.5px] border-stroke-secondary bg-surface-primary focus-ring checked:border-[5px] checked:border-surface-brand disabled:cursor-not-allowed disabled:border-stroke-primary disabled:bg-surface-tertiary disabled:checked:border-stroke-secondary') }}
    />

    <span class="flex flex-col">
        <span class="text-label text-content-primary group-has-disabled:text-content-tertiary">{{ $label ?? $slot }}</span>
        @if ($description)
            <span class="text-caption text-content-secondary">{{ $description }}</span>
        @endif
    </span>
</label>
