@props([
    'breadcrumbs' => [],
    'name' => '',
    'initials' => null,
    'email' => null,
    'role' => null,
    'drawer' => 'app-sidebar',
])

{{--
    64px bar: breadcrumb on the left; an optional `freshness` slot and the user menu on the right.
    drawer: id of the off-canvas sidebar the hamburger opens below lg (Alpine `drawer` state), or null for no hamburger.
--}}
<header {{ $attributes->class('flex min-h-16 flex-wrap items-center justify-between gap-3 border-b border-stroke-primary bg-surface-primary px-6 py-3') }}>
    <div class="flex min-w-0 items-center gap-2">
        @if ($drawer)
            <x-nb.button
                variant="tertiary"
                size="sm"
                icon-only
                class="-ml-2 lg:hidden"
                aria-label="Buka menu"
                aria-controls="{{ $drawer }}"
                aria-expanded="false"
                x-bind:aria-expanded="drawer"
                x-on:click="drawer = true"
            >
                <x-nb.icon name="menu" />
            </x-nb.button>
        @endif

        <x-nb.breadcrumb :items="$breadcrumbs" separator="/" size="md" />
    </div>

    <div class="flex flex-wrap items-center gap-2">
        {{ $freshness ?? '' }}

        <flux:dropdown position="bottom" align="end">
            <button
                type="button"
                data-test="sidebar-menu-button"
                class="flex items-center gap-3 rounded-lg py-1 pr-1 pl-2 text-left transition-colors hover:bg-surface-secondary focus-ring"
            >
                <x-nb.avatar :name="$name" :initials="$initials" :size="32" />
                <span class="flex flex-col max-sm:sr-only">
                    <span class="text-label text-content-primary">{{ $name }}</span>
                    @if ($role)
                        <span class="text-caption text-content-tertiary">{{ $role }}</span>
                    @endif
                </span>
                <x-nb.icon name="chevron-down" :size="16" class="text-content-tertiary" />
            </button>

            <flux:menu>
                <div class="flex flex-col px-3 py-2">
                    <span class="truncate text-heading-sm text-content-primary">{{ $name }}</span>
                    @if ($email)
                        <span class="truncate text-caption text-content-tertiary">{{ $email }}</span>
                    @endif
                </div>

                <flux:menu.separator />

                <flux:menu.item :href="route('profile.edit')" wire:navigate>
                    <x-nb.icon name="settings" :size="16" class="text-content-secondary" />
                    Pengaturan
                </flux:menu.item>

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" class="w-full cursor-pointer" data-test="logout-button">
                        <x-nb.icon name="logout" :size="16" class="text-content-secondary" />
                        Keluar
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </div>
</header>
