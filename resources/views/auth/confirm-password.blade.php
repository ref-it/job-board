<x-guest-layout>
    <flux:heading size="xl" level="1">{{ __('account.confirm_password') }}</flux:heading>
    <flux:text>{{ __('account.secure_area') }}</flux:text>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-6">
        @csrf

        <flux:input icon="key-round" type="password" name="password" :label="__('account.password')" required autocomplete="current-password" viewable />

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary" icon="check">{{ __('account.confirm') }}</flux:button>
        </div>
    </form>
</x-guest-layout>
