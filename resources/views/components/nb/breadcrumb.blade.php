@blaze

@props([
    'items' => [],
    'label' => 'Breadcrumb',
    'separator' => '›',
    'size' => 'sm',
])

{{--
    @param list<array{label: string, href?: string|null}> $items  The last item is the current page.
--}}
<nav aria-label="{{ $label }}" {{ $attributes->class('min-w-0') }}>
    <ol @class(['flex flex-wrap items-center gap-1.5', $size === 'md' ? 'text-body' : 'text-body-sm'])>
        @foreach ($items as $item)
            <li class="flex items-center gap-1.5">
                @if (! $loop->first)
                    <span aria-hidden="true" class="text-content-tertiary">{{ $separator }}</span>
                @endif

                @if ($loop->last)
                    <span aria-current="page" class="font-semibold text-content-primary">{{ $item['label'] }}</span>
                @elseif (! empty($item['href']))
                    <a href="{{ $item['href'] }}" class="rounded-sm font-medium text-content-brand hover:text-surface-brand-hover focus-ring">{{ $item['label'] }}</a>
                @else
                    <span class="font-medium text-content-secondary">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
