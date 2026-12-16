<x-layouts::auth :title="__('Reset password')">
    <x-auth-header :title="__('Reset password')" :description="__('Please enter your new password below')" />

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">

        <x-nb.field :label="__('Email')" for="email" name="email">
            <x-nb.input
                id="email"
                name="email"
                type="email"
                value="{{ request('email') }}"
                required
                autocomplete="email"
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

        <x-nb.button type="submit" class="w-full" data-test="reset-password-button">
            {{ __('Reset password') }}
        </x-nb.button>
    </form>
</x-layouts::auth>
