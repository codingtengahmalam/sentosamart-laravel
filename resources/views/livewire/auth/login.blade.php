<x-layouts::auth :title="__('Log in')">
    <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email and password below to log in')" />

    <x-auth-session-status :status="session('status')" />

    <x-passkey-verify />

    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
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

        <div class="relative">
            <x-nb.field :label="__('Password')" for="password" name="password">
                <x-nb.input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />
            </x-nb.field>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="absolute top-0 right-0 rounded-sm text-body-sm font-semibold text-content-brand underline-offset-3 hover:underline focus-ring" wire:navigate>
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <x-nb.checkbox name="remember" :label="__('Remember me')" :checked="(bool) old('remember')" />

        <x-nb.button type="submit" class="w-full" data-test="login-button">
            {{ __('Log in') }}
        </x-nb.button>
    </form>

    @if (Route::has('register'))
        <p class="text-center text-body-sm text-content-secondary">
            {{ __('Don\'t have an account?') }}
            <a href="{{ route('register') }}" class="rounded-sm font-semibold text-content-brand underline-offset-3 hover:underline focus-ring" wire:navigate>{{ __('Sign up') }}</a>
        </p>
    @endif
</x-layouts::auth>
