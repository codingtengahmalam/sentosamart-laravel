@props([
    'items' => [],
    'current' => null,
    'user' => null,
    'label' => 'Navigasi utama',
    'idPrefix' => 'nav',
    'footer' => 'Semua angka dalam Rupiah. Zona waktu WIB.',
])

{{--
    items: the menu, see App\Support\Navigation::main(). current: the current route name (defaults to the request's).
    Items whose route does not exist or whose `visible` rule fails are not rendered; neither are empty groups.
--}}
@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $current ??= request()->route()?->getName();
    $user ??= auth()->user();

    $resolve = function (array $items) use (&$resolve, $current, $user): array {
        $resolved = [];

        foreach ($items as $item) {
            if (isset($item['visible']) && ! $item['visible']($user)) {
                continue;
            }

            if (isset($item['children'])) {
                $item['children'] = $resolve($item['children']);

                if ($item['children'] === []) {
                    continue;
                }

                $item['active'] = collect($item['children'])->contains('active', true);
            } else {
                if (isset($item['route'])) {
                    if (! Route::has($item['route'])) {
                        continue;
                    }

                    $item['href'] = route($item['route']);
                }

                $pattern = $item['active'] ?? $item['route'] ?? null;
                $item['active'] = is_bool($pattern) ? $pattern : ($pattern !== null && $current !== null && Str::is($pattern, $current));
            }

            $resolved[] = $item;
        }

        return $resolved;
    };

    $menu = $resolve($items);
    $linkClasses = fn (bool $active): array => [
        'flex items-center gap-3 rounded-md text-label transition-colors focus-ring',
        $active ? 'bg-surface-brand-subtle font-semibold text-content-brand' : 'text-content-secondary hover:bg-surface-tertiary hover:text-content-primary',
    ];
@endphp

<nav aria-label="{{ $label }}" {{ $attributes->class('flex flex-col gap-6 bg-surface-primary px-3 py-5') }}>
    <x-nb.logo :size="36" wordmark subtitle="Back office" class="px-3" />

    <ul class="flex flex-col gap-0.5">
        @foreach ($menu as $item)
            <li>
                @if (isset($item['children']))
                    @php
                        $open = $item['active'] || ($item['open'] ?? true);
                        $groupId = $idPrefix.'-'.Str::slug($item['label']);
                    @endphp
                    <div x-data="{ open: @js($open) }">
                        <button
                            type="button"
                            x-on:click="open = ! open"
                            aria-expanded="{{ $open ? 'true' : 'false' }}"
                            x-bind:aria-expanded="open"
                            aria-controls="{{ $groupId }}"
                            class="flex min-h-10 w-full items-center gap-3 rounded-md px-3 py-2 text-left text-heading-sm text-content-primary transition-colors hover:bg-surface-tertiary focus-ring"
                        >
                            @isset($item['icon'])
                                <x-nb.icon :name="$item['icon']" />
                            @endisset
                            <span>{{ $item['label'] }}</span>
                            <x-nb.icon
                                name="chevron-down"
                                :size="16"
                                @class(['ml-auto text-content-tertiary transition-transform', 'rotate-180' => $open])
                                x-bind:class="{ 'rotate-180': open }"
                            />
                        </button>

                        <ul id="{{ $groupId }}" x-show="open" @unless ($open) style="display: none" @endunless class="flex flex-col gap-0.5 pt-0.5">
                            @foreach ($item['children'] as $child)
                                <li>
                                    <a
                                        href="{{ $child['href'] ?? '#' }}"
                                        @if ($child['active']) aria-current="page" @endif
                                        @isset($child['route']) wire:navigate @endisset
                                        @class([...$linkClasses($child['active']), 'min-h-9 py-2 pr-3 pl-11'])
                                    >
                                        <span>{{ $child['label'] }}</span>
                                        @if (isset($child['count']) && $child['count'] !== '')
                                            <span data-nav-count class="ml-auto rounded-full bg-surface-tertiary px-2 py-0.5 text-caption font-medium text-content-primary">{{ $child['count'] }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <a
                        href="{{ $item['href'] ?? '#' }}"
                        @if ($item['active']) aria-current="page" @endif
                        @isset($item['route']) wire:navigate @endisset
                        @class([...$linkClasses($item['active']), 'min-h-10 px-3 py-2'])
                    >
                        @isset($item['icon'])
                            <x-nb.icon :name="$item['icon']" />
                        @endisset
                        <span>{{ $item['label'] }}</span>
                        @if (isset($item['count']) && $item['count'] !== '')
                            <span data-nav-count class="ml-auto rounded-full bg-surface-tertiary px-2 py-0.5 text-caption font-medium text-content-primary">{{ $item['count'] }}</span>
                        @endif
                    </a>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($footer)
        <p class="mt-auto border-t border-stroke-primary px-3 pt-4 text-caption text-content-tertiary">{{ $footer }}</p>
    @endif
</nav>
