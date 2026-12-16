<x-layouts::auth :title="__('Forgot password')">
    <x-auth-header :title="__('Forgot password')" :description="__('Enter your email to receive a password reset link')" />

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-nb.field :label="__('Email address')" for="email" name="email">
            <x-nb.input
                id="email"
                name="email"
                type="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />
        </x-nb.field>

        <x-nb.button type="submit" class="w-full" data-test="email-password-reset-link-button">
            {{ __('Email password reset link') }}
        </x-nb.button>
    </form>

    <p class="text-center text-body-sm text-content-secondary">
        {{ __('Or, return to') }}
        <a href="{{ route('login') }}" class="rounded-sm font-semibold text-content-brand underline-offset-3 hover:underline focus-ring" wire:navigate>{{ __('log in') }}</a>
    </p>
</x-layouts::auth>
