@props([
    'minWidth' => null,
    'caption' => null,
])

<div {{ $attributes->class('min-w-0 overflow-hidden rounded-lg border border-stroke-primary bg-surface-primary') }}>
    <div
        class="overflow-x-auto focus-ring"
        @if ($caption) role="region" aria-label="{{ $caption }}" tabindex="0" @endif
    >
        <table class="w-full border-collapse text-body-sm text-content-primary" @if ($minWidth) style="min-width: {{ (int) $minWidth }}px" @endif>
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif

            @isset($head)
                <thead>{{ $head }}</thead>
            @endisset

            <tbody class="[&>tr:last-child>*]:border-b-0">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="border-t border-stroke-primary px-4 py-3 text-caption text-content-tertiary">{{ $footer }}</div>
    @endisset
</div>
