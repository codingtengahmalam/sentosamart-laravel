<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-surface-primary">
        <div class="grid min-h-dvh lg:grid-cols-2">
            <div class="hidden flex-col justify-between bg-surface-brand p-10 text-content-on-brand lg:flex">
                <a href="{{ route('home') }}" class="self-start rounded-lg focus-ring" wire:navigate>
                    <x-nb.logo inverse wordmark subtitle="Back office" />
                </a>

                <p class="max-w-md text-heading-xl tracking-heading">{{ __('Monitor sales, stock and members across every store in one place.') }}</p>
            </div>

            <div class="flex items-center justify-center p-6 md:p-10">
                <div class="flex w-full max-w-sm flex-col gap-6">
                    <a href="{{ route('home') }}" class="self-center rounded-lg focus-ring lg:hidden" wire:navigate>
                        <x-nb.logo wordmark subtitle="Back office" />
                    </a>

                    <main class="flex flex-col gap-6">
                        {{ $slot }}
                    </main>
                </div>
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
