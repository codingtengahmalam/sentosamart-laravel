<x-nb.card :title="__('Delete account')" :meta="__('Delete your account and all of its resources')">
    <div>
        <flux:modal.trigger name="confirm-user-deletion">
            <x-nb.button variant="danger" data-test="delete-user-button">
                <x-nb.icon name="trash" :size="16" />
                {{ __('Delete account') }}
            </x-nb.button>
        </flux:modal.trigger>
    </div>

    <x-nb.modal
        name="confirm-user-deletion"
        :title="__('Are you sure you want to delete your account?')"
        :description="__('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.')"
        :show="$errors->isNotEmpty()"
    >
        <form id="delete-user-form" method="POST" wire:submit="deleteUser" class="flex flex-col gap-4">
            <x-nb.field :label="__('Password')" for="delete-user-password" name="password">
                <x-nb.input id="delete-user-password" wire:model="password" type="password" autocomplete="current-password" viewable />
            </x-nb.field>
        </form>

        <x-slot:footer>
            <flux:modal.close>
                <x-nb.button variant="secondary">{{ __('Cancel') }}</x-nb.button>
            </flux:modal.close>

            <x-nb.button variant="danger" type="submit" form="delete-user-form" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </x-nb.button>
        </x-slot:footer>
    </x-nb.modal>
</x-nb.card>
