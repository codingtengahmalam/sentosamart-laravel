<div
    class="flex flex-col gap-3 rounded-lg border border-stroke-primary bg-surface-secondary p-4"
    wire:cloak
    x-data="{ showRecoveryCodes: false }"
>
    <div class="flex flex-col gap-1">
        <h3 class="flex items-center gap-2 text-heading-sm text-content-primary">
            <x-nb.icon name="lock" :size="16" class="text-content-secondary" />
            {{ __('2FA recovery codes') }}
        </h3>
        <p class="text-body-sm text-content-secondary">
            {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <x-nb.button
            variant="secondary"
            size="sm"
            x-show="! showRecoveryCodes"
            wire:click="viewRecoveryCodes"
            x-on:click="showRecoveryCodes = true"
            aria-expanded="false"
            aria-controls="recovery-codes-section"
        >
            <x-nb.icon name="eye" :size="16" />
            {{ __('View recovery codes') }}
        </x-nb.button>

        <x-nb.button
            variant="secondary"
            size="sm"
            x-show="showRecoveryCodes"
            x-cloak
            x-on:click="showRecoveryCodes = false"
            aria-expanded="true"
            aria-controls="recovery-codes-section"
        >
            <x-nb.icon name="eye-off" :size="16" />
            {{ __('Hide recovery codes') }}
        </x-nb.button>

        @if (filled($recoveryCodes))
            <x-nb.button
                variant="tertiary"
                size="sm"
                x-show="showRecoveryCodes"
                x-cloak
                wire:click="regenerateRecoveryCodes"
            >
                <x-nb.icon name="refresh" :size="16" />
                {{ __('Regenerate codes') }}
            </x-nb.button>
        @endif
    </div>

    <div
        x-show="showRecoveryCodes"
        x-cloak
        id="recovery-codes-section"
        x-bind:aria-hidden="! showRecoveryCodes"
        class="flex flex-col gap-3"
    >
        @error('recoveryCodes')
            <x-nb.alert tone="negative">{{ $message }}</x-nb.alert>
        @enderror

        @if (filled($recoveryCodes))
            <ul
                class="grid gap-1 rounded-md border border-stroke-primary bg-surface-primary p-3 font-mono text-body-sm text-content-primary sm:grid-cols-2"
                aria-label="{{ __('Recovery codes') }}"
            >
                @foreach ($recoveryCodes as $code)
                    <li class="select-text" wire:loading.class="opacity-50">{{ $code }}</li>
                @endforeach
            </ul>
            <p class="text-caption text-content-tertiary">
                {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.') }}
            </p>
        @endif
    </div>
</div>
