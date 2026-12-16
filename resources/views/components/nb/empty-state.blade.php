@blaze

@props([
    'icon' => 'database',
    'title',
    'description' => null,
])

<div {{ $attributes->class('flex flex-col items-center gap-2 px-4 py-6 text-center') }}>
    <span class="flex size-11 items-center justify-center rounded-full bg-surface-tertiary text-content-secondary">
        <x-nb.icon :name="$icon" :size="20" />
    </span>
    <span class="text-heading-sm text-content-primary">{{ $title }}</span>
    @if ($description)
        <x-nb.meta>{{ $description }}</x-nb.meta>
    @endif
    @isset($action)
        <div class="mt-1">{{ $action }}</div>
    @endisset
</div>
