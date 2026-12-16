<x-settings.layout current="profile">
    <x-nb.card :title="__('Profile')" :meta="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="flex flex-col gap-5">
            <x-nb.field :label="__('Name')" for="name" name="name" required>
                <x-nb.input id="name" wire:model="name" type="text" required autofocus autocomplete="name" />
            </x-nb.field>

            <x-nb.field :label="__('Email')" for="email" name="email" required>
                <x-nb.input id="email" wire:model="email" type="email" required autocomplete="email" />
            </x-nb.field>

            <div class="flex items-center gap-3">
                <x-nb.button type="submit" data-test="update-profile-button">{{ __('Save') }}</x-nb.button>
            </div>
        </form>
    </x-nb.card>

    <livewire:settings.delete-user-form />
</x-settings.layout>
