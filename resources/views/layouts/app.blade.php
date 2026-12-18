{{--
    Nabita app shell (issue #11): persistent sidebar at lg and up, an off-canvas drawer below lg, and the topbar.
    Pass `title`, and optionally `breadcrumbs` (list of [label, href?]); the breadcrumb defaults to the title.
--}}
@php
    $user = auth()->user();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-surface-secondary">
        <div x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false" class="lg:flex">
            <div
                x-show="drawer"
                x-transition.opacity
                x-on:click="drawer = false"
                style="display: none"
                aria-hidden="true"
                class="fixed inset-0 z-30 bg-surface-overlay lg:hidden"
            ></div>

            <aside
                id="app-sidebar"
                x-trap.inert.noscroll="drawer"
                x-bind:class="{ 'max-lg:invisible max-lg:-translate-x-full': ! drawer }"
                class="fixed inset-y-0 left-0 z-40 flex w-58 shrink-0 flex-col overflow-y-auto border-r border-stroke-primary bg-surface-primary transition-[translate,visibility] duration-300 ease-drawer max-lg:invisible max-lg:-translate-x-full lg:sticky lg:top-0 lg:h-screen"
            >
                <x-nb.button
                    variant="tertiary"
                    size="sm"
                    icon-only
                    class="absolute top-5 right-3 lg:hidden"
                    aria-label="Tutup menu"
                    x-on:click="drawer = false"
                >
                    <x-nb.icon name="x" />
                </x-nb.button>

                <x-nb.sidebar :items="App\Support\Navigation::main()" :user="$user" class="flex-1" />
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <x-nb.topbar
                    :breadcrumbs="$breadcrumbs ?? [['label' => $title ?? config('app.name')]]"
                    :name="$user?->name ?? ''"
                    :initials="$user?->initials()"
                    :email="$user?->email"
                    :role="$user?->role?->label()"
                />

                <main class="flex w-full max-w-310 flex-col gap-4 p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
