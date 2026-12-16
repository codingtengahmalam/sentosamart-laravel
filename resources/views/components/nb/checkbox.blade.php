@props([
    'label' => null,
    'description' => null,
])

<label {{ $attributes->only('class')->class('group inline-flex cursor-pointer items-start gap-2 has-disabled:cursor-not-allowed') }}>
    <span class="relative mt-0.5 flex size-4 shrink-0">
        <input
            type="checkbox"
            {{ $attributes->except('class')->class('peer size-4 shrink-0 cursor-pointer appearance-none rounded-base border-[1.5px] border-stroke-secondary bg-surface-primary focus-ring checked:border-surface-brand checked:bg-surface-brand disabled:cursor-not-allowed disabled:border-stroke-primary disabled:bg-surface-tertiary disabled:checked:bg-stroke-secondary') }}
        />
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute inset-0 m-auto hidden size-3 text-content-on-brand peer-checked:block"><path d="M5 12l5 5L20 7" /></svg>
    </span>

    <span class="flex flex-col">
        <span class="text-label text-content-primary group-has-disabled:text-content-tertiary">{{ $label ?? $slot }}</span>
        @if ($description)
            <span class="text-caption text-content-secondary">{{ $description }}</span>
        @endif
    </span>
</label>
