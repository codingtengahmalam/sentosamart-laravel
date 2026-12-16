@assets
@vite('resources/js/passkeys.js')
@endassets

<div
    x-data="{
        supported: false,
        showForm: false,
        name: '',
        loading: false,
        error: null,
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        getDefaultPasskeyName() {
            const ua = navigator.userAgent;

            const browser = [
                { pattern: /Edg|Edge/, name: 'Edge' },
                { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
                { pattern: /Firefox|FxiOS/, name: 'Firefox' },
                { pattern: /Chrome|CriOS/, name: 'Chrome' },
                { pattern: /Safari/, name: 'Safari' },
            ].find(({ pattern }) => pattern.test(ua))?.name;

            const os = [
                { pattern: /iPhone/, name: 'iPhone' },
                { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
                { pattern: /Android/, name: 'Android' },
                { pattern: /Mac/, name: 'Mac' },
                { pattern: /Windows/, name: 'Windows' },
            ].find(({ pattern }) => pattern.test(ua))?.name;

            return [browser, os].filter(Boolean).join(' on ') || '';
        },
        init() {
            this.name = this.getDefaultPasskeyName();
            this.updateSupport();

            window.addEventListener('passkeys:ready', () => this.updateSupport(), { once: true });
        },
        async register() {
            if (!this.name.trim()) return;

            this.loading = true;
            this.error = null;

            try {
                await window.Passkeys.register({ name: this.name });
                this.name = '';
                this.showForm = false;
                await $wire.loadPasskeys();
            } catch (e) {
                if (e.constructor?.name !== 'UserCancelledError') {
                    this.error = e.message;
                }
            } finally {
                this.loading = false;
            }
        },
        cancel() {
            this.showForm = false;
            this.name = '';
            this.error = null;
        },
    }"
>
    <template x-if="!supported">
        <p class="text-body-sm text-content-tertiary">{{ __('Passkeys are not supported in this browser.') }}</p>
    </template>

    <template x-if="supported && !showForm">
        <div>
            <x-nb.button variant="secondary" x-on:click="showForm = true">
                <x-nb.icon name="plus" :size="16" />
                {{ __('Add passkey') }}
            </x-nb.button>
        </div>
    </template>

    <template x-if="supported && showForm">
        <div class="flex flex-col gap-4 rounded-lg border border-stroke-primary bg-surface-secondary p-4">
            <x-nb.field :label="__('Passkey name')" for="passkey-name" :help="__('Give this passkey a name to help you identify it later.')">
                <x-nb.input
                    id="passkey-name"
                    x-model="name"
                    placeholder="{{ __('e.g., MacBook Pro, iPhone') }}"
                    aria-describedby="passkey-name-description"
                    x-on:keydown.enter.prevent="register()"
                    x-ref="passkeyNameInput"
                    x-init="$nextTick(() => $refs.passkeyNameInput?.focus())"
                />
            </x-nb.field>

            <p x-show="error" x-text="error" x-cloak role="alert" class="text-caption text-negative-fg"></p>

            <div class="flex flex-wrap gap-2">
                <x-nb.button
                    x-on:click="register()"
                    x-bind:disabled="loading || !name.trim()"
                    class="disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span x-show="!loading">{{ __('Register passkey') }}</span>
                    <span x-show="loading" x-cloak>{{ __('Registering...') }}</span>
                </x-nb.button>
                <x-nb.button variant="tertiary" x-on:click="cancel()">
                    {{ __('Cancel') }}
                </x-nb.button>
            </div>
        </div>
    </template>
</div>
