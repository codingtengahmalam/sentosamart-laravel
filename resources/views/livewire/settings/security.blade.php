<x-settings.layout current="security">
    <x-nb.card :title="__('Update password')" :meta="__('Ensure your account is using a long, random password to stay secure')">
        <form method="POST" wire:submit="updatePassword" class="flex flex-col gap-5">
            <x-nb.field :label="__('Current password')" for="current_password" name="current_password" required>
                <x-nb.input
                    id="current_password"
                    wire:model="current_password"
                    type="password"
                    required
                    autocomplete="current-password"
                    viewable
                />
            </x-nb.field>

            <x-nb.field :label="__('New password')" for="password" name="password" required>
                <x-nb.input
                    id="password"
                    wire:model="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
            </x-nb.field>

            <x-nb.field :label="__('Confirm password')" for="password_confirmation" name="password_confirmation" required>
                <x-nb.input
                    id="password_confirmation"
                    wire:model="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
            </x-nb.field>

            <div class="flex items-center gap-3">
                <x-nb.button type="submit" data-test="update-password-button">{{ __('Save') }}</x-nb.button>
            </div>
        </form>
    </x-nb.card>

    @if ($canManageTwoFactor)
        <x-nb.card :title="__('Two-factor authentication')" :meta="__('Manage your two-factor authentication settings')" wire:cloak>
            <x-slot:actions>
                @if ($twoFactorEnabled)
                    <x-nb.badge tone="positive">{{ __('Enabled') }}</x-nb.badge>
                @else
                    <x-nb.badge>{{ __('Disabled') }}</x-nb.badge>
                @endif
            </x-slot:actions>

            @if ($twoFactorEnabled)
                <p class="text-body text-content-secondary">
                    {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                </p>

                <div>
                    <x-nb.button variant="danger" wire:click="disable" data-test="disable-two-factor-button">
                        {{ __('Disable 2FA') }}
                    </x-nb.button>
                </div>

                <livewire:settings.two-factor.recovery-codes :$requiresConfirmation />
            @else
                <p class="text-body text-content-secondary">
                    {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                </p>

                <div>
                    <x-nb.button wire:click="enable" data-test="enable-two-factor-button">
                        {{ __('Enable 2FA') }}
                    </x-nb.button>
                </div>
            @endif
        </x-nb.card>

        <x-nb.modal
            name="two-factor-setup-modal"
            :title="$this->modalConfig['title']"
            :description="$this->modalConfig['description']"
            wire:model="showModal"
            @close="closeModal"
        >
            @if ($showVerificationStep)
                <div
                    class="flex flex-col gap-4"
                    x-data
                    x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                >
                    <x-nb.field :label="__('Authentication code')" for="two-factor-code" name="code">
                        <x-nb.input
                            id="two-factor-code"
                            wire:model="code"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="6"
                            autocomplete="one-time-code"
                            class="[&_input]:text-center [&_input]:font-mono [&_input]:text-heading-md [&_input]:tracking-[0.5em]"
                        />
                    </x-nb.field>

                    <div class="grid grid-cols-2 gap-2">
                        <x-nb.button variant="secondary" wire:click="resetVerification">
                            {{ __('Back') }}
                        </x-nb.button>

                        <x-nb.button
                            wire:click="confirmTwoFactor"
                            x-bind:disabled="$wire.code.length < 6"
                            class="disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ __('Confirm') }}
                        </x-nb.button>
                    </div>
                </div>
            @else
                @error('setupData')
                    <x-nb.alert tone="negative">{{ $message }}</x-nb.alert>
                @enderror

                <div class="mx-auto flex aspect-square w-56 items-center justify-center overflow-hidden rounded-lg border border-stroke-primary bg-surface-primary p-3">
                    @empty($qrCodeSvg)
                        <x-nb.skeleton.group :label="__('Loading QR code')" class="size-full">
                            <x-nb.skeleton class="size-full" />
                        </x-nb.skeleton.group>
                    @else
                        <div class="size-full [&_svg]:size-full" role="img" aria-label="{{ __('QR code for your authenticator app') }}">
                            {!! $qrCodeSvg !!}
                        </div>
                    @endempty
                </div>

                <div class="flex items-center gap-3 text-caption text-content-tertiary">
                    <span class="h-px flex-1 bg-stroke-primary" aria-hidden="true"></span>
                    {{ __('or, enter the code manually') }}
                    <span class="h-px flex-1 bg-stroke-primary" aria-hidden="true"></span>
                </div>

                <div
                    x-data="{
                        copied: false,
                        async copy() {
                            try {
                                await navigator.clipboard.writeText(@js($manualSetupKey));
                                this.copied = true;
                                setTimeout(() => this.copied = false, 1500);
                            } catch (e) {
                                console.warn('Could not copy to clipboard');
                            }
                        },
                    }"
                >
                    @empty($manualSetupKey)
                        <x-nb.skeleton.group :label="__('Loading setup key')">
                            <x-nb.skeleton class="h-10 rounded-lg" />
                        </x-nb.skeleton.group>
                    @else
                        <x-nb.input
                            readonly
                            :value="$manualSetupKey"
                            aria-label="{{ __('Setup key') }}"
                            class="[&_input]:font-mono"
                        >
                            <x-slot:trailing>
                                <button
                                    type="button"
                                    x-on:click="copy()"
                                    aria-label="{{ __('Copy setup key') }}"
                                    class="-mr-1.5 flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-content-secondary hover:bg-surface-tertiary hover:text-content-primary focus-ring"
                                >
                                    <x-nb.icon name="copy" :size="16" x-show="! copied" />
                                    <x-nb.icon name="check" :size="16" x-show="copied" x-cloak class="text-positive-fg" />
                                </button>
                            </x-slot:trailing>
                        </x-nb.input>
                        <span class="sr-only" role="status" x-text="copied ? @js(__('Copied')) : ''"></span>
                    @endempty
                </div>

                <x-nb.button
                    :disabled="$errors->has('setupData')"
                    wire:click="showVerificationIfNecessary"
                    class="w-full disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ $this->modalConfig['buttonText'] }}
                </x-nb.button>
            @endif
        </x-nb.modal>
    @endif

    @if ($canManagePasskeys)
        <x-nb.card :title="__('Passkeys')" :meta="__('Manage your passkeys for passwordless sign-in')" wire:cloak>
            @if (count($passkeys) > 0)
                <ul class="flex flex-col divide-y divide-stroke-primary rounded-lg border border-stroke-primary" aria-label="{{ __('Passkeys') }}">
                    @foreach ($passkeys as $passkey)
                        <li class="flex items-center justify-between gap-3 p-4" wire:key="passkey-{{ $passkey['id'] }}">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-surface-tertiary text-content-secondary" aria-hidden="true">
                                    <x-nb.icon name="key" :size="20" />
                                </span>
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="truncate text-heading-sm text-content-primary">{{ $passkey['name'] }}</span>
                                        @if ($passkey['authenticator'])
                                            <x-nb.badge>{{ $passkey['authenticator'] }}</x-nb.badge>
                                        @endif
                                    </div>
                                    <x-nb.meta>
                                        {{ __('Added :time', ['time' => $passkey['created_at_diff']]) }}
                                        @if ($passkey['last_used_at_diff'])
                                            · {{ __('Last used :time', ['time' => $passkey['last_used_at_diff']]) }}
                                        @endif
                                    </x-nb.meta>
                                </div>
                            </div>

                            <x-nb.button
                                variant="tertiary"
                                size="sm"
                                icon-only
                                wire:click="confirmDelete({{ $passkey['id'] }})"
                                aria-label="{{ __('Remove passkey :name', ['name' => $passkey['name']]) }}"
                                class="text-negative-fg hover:bg-negative-bg"
                            >
                                <x-nb.icon name="trash" :size="16" />
                            </x-nb.button>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-nb.empty-state
                    icon="key"
                    :title="__('No passkeys yet')"
                    :description="__('Add a passkey to sign in without a password')"
                    class="rounded-lg border border-dashed border-stroke-primary"
                />
            @endif

            <x-passkey-registration />
        </x-nb.card>
    @endif

    @php
        $removePasskeyDescription = __('Are you sure you want to remove the passkey ":name"? You will no longer be able to use it to sign in.', ['name' => $deletingPasskeyName]);
    @endphp

    <x-nb.modal
        name="delete-passkey-modal"
        :title="__('Remove passkey')"
        :description="$removePasskeyDescription"
        wire:model="showDeleteModal"
        @close="closeDeleteModal"
    >
        <x-slot:footer>
            <x-nb.button variant="secondary" wire:click="closeDeleteModal">{{ __('Cancel') }}</x-nb.button>
            <x-nb.button variant="danger" wire:click="deletePasskey">{{ __('Remove passkey') }}</x-nb.button>
        </x-slot:footer>
    </x-nb.modal>
</x-settings.layout>
