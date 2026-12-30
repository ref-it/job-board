<x-app-layout>
    <div class="p-6 sm:px-8 space-y-8">
        <flux:heading size="xl" level="1">{{ __('account.profile') }}</flux:heading>

        @include('profile.partials.update-profile-information-form')
        <livewire:profile.company />
        <livewire:profile.logo />
        @include('profile.partials.update-password-form')
        @include('profile.partials.delete-user-form')
    </div>
</x-app-layout>
