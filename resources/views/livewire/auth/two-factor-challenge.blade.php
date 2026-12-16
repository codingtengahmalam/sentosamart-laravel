<x-layouts::auth :title="__('Two-factor challenge')">
    <div
        class="flex flex-col gap-6"
        x-data="{
            showRecoveryInput: @js($errors->has('recovery_code')),
            code: '',
            recovery_code: '',
            init() {
                if (! this.showRecoveryInput) {
                    this.$nextTick(() => this.$refs.code?.focus());
                }
            },
            toggleInput() {
                this.showRecoveryInput = ! this.showRecoveryInput;

                this.code = '';
                this.recovery_code = '';

                this.$nextTick(() => {
                    this.showRecoveryInput
                        ? this.$refs.recovery_code?.focus()
                        : this.$refs.code?.focus();
                });
            },
        }"
    >
        <div x-show="! showRecoveryInput" @if ($errors->has('recovery_code')) style="display: none" @endif>
            <x-auth-header
                :title="__('Authentication code')"
                :description="__('Enter the authentication code provided by your authenticator application.')"
            />
        </div>

        <div x-show="showRecoveryInput" @unless ($errors->has('recovery_code')) style="display: none" @endunless>
            <x-auth-header
                :title="__('Recovery code')"
                :description="__('Please confirm access to your account by entering one of your emergency recovery codes.')"
            />
        </div>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-5">
            @csrf

            <div x-show="! showRecoveryInput" @if ($errors->has('recovery_code')) style="display: none" @endif>
                <x-nb.field :label="__('Authentication code')" for="code" name="code">
                    <x-nb.input
                        id="code"
                        name="code"
                        x-ref="code"
                        x-model="code"
                        x-bind:required="! showRecoveryInput"
                        x-bind:disabled="showRecoveryInput"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="6"
                        autocomplete="one-time-code"
                        class="[&_input]:text-center [&_input]:font-mono [&_input]:text-heading-md [&_input]:tracking-[0.5em]"
                    />
                </x-nb.field>
            </div>

            <div x-show="showRecoveryInput" @unless ($errors->has('recovery_code')) style="display: none" @endunless>
                <x-nb.field :label="__('Recovery code')" for="recovery_code" name="recovery_code">
                    <x-nb.input
                        id="recovery_code"
                        name="recovery_code"
                        type="text"
                        x-ref="recovery_code"
                        x-model="recovery_code"
                        x-bind:required="showRecoveryInput"
                        x-bind:disabled="! showRecoveryInput"
                        autocomplete="one-time-code"
                    />
                </x-nb.field>
            </div>

            <x-nb.button type="submit" class="w-full">
                {{ __('Continue') }}
            </x-nb.button>
        </form>

        <p class="text-center text-body-sm text-content-secondary">
            {{ __('or you can') }}
            <button type="button" x-show="! showRecoveryInput" x-on:click="toggleInput()" class="cursor-pointer rounded-sm font-semibold text-content-brand underline-offset-3 hover:underline focus-ring">{{ __('login using a recovery code') }}</button>
            <button type="button" x-show="showRecoveryInput" x-cloak x-on:click="toggleInput()" class="cursor-pointer rounded-sm font-semibold text-content-brand underline-offset-3 hover:underline focus-ring">{{ __('login using an authentication code') }}</button>
        </p>
    </div>
</x-layouts::auth>
