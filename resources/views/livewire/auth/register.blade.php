<x-layouts::auth :title="__('Register')">
    <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-nb.field :label="__('Name')" for="name" name="name">
            <x-nb.input
                id="name"
                name="name"
                type="text"
                :value="old('name')"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />
        </x-nb.field>

        <x-nb.field :label="__('Email address')" for="email" name="email">
            <x-nb.input
                id="email"
                name="email"
                type="email"
                :value="old('email')"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />
        </x-nb.field>

        <x-nb.field :label="__('Password')" for="password" name="password">
            <x-nb.input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />
        </x-nb.field>

        <x-nb.field :label="__('Confirm password')" for="password_confirmation" name="password_confirmation">
            <x-nb.input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />
        </x-nb.field>

        <x-nb.button type="submit" class="w-full" data-test="register-user-button">
            {{ __('Create account') }}
        </x-nb.button>
    </form>

    <p class="text-center text-body-sm text-content-secondary">
        {{ __('Already have an account?') }}
        <a href="{{ route('login') }}" class="rounded-sm font-semibold text-content-brand underline-offset-3 hover:underline focus-ring" wire:navigate>{{ __('Log in') }}</a>
    </p>
</x-layouts::auth>
