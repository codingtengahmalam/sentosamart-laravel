@props([
    'label' => null,
    'description' => null,
])

<label {{ $attributes->only('class')->class('group flex cursor-pointer items-center gap-2 rounded-lg border border-stroke-primary bg-surface-primary px-3 py-2.5 text-body text-content-primary has-checked:border-content-brand has-checked:bg-surface-brand-subtle has-disabled:cursor-not-allowed has-disabled:bg-surface-tertiary has-disabled:text-content-tertiary') }}>
    <input
        type="radio"
        {{ $attributes->except('class')->class('size-4 shrink-0 cursor-pointer appearance-none self-start mt-0.5 rounded-full border-[1.5px] border-stroke-secondary bg-surface-primary focus-ring checked:border-[5px] checked:border-surface-brand disabled:cursor-not-allowed disabled:border-stroke-primary') }}
    />

    <span class="flex flex-col">
        <span>{{ $label ?? $slot }}</span>
        @if ($description)
            <span class="text-caption text-content-secondary">{{ $description }}</span>
        @endif
    </span>
</label>
