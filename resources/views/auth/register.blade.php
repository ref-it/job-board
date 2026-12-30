<x-guest-layout>
    <flux:heading size="xl" level="1">{{ __('account.register') }}</flux:heading>

    <form method="POST" action="{{ route('register') }}" class="space-y-6">
        @csrf

        <flux:input icon="user" name="name" :value="old('name')" :label="__('account.name')" required autofocus autocomplete="name" />
        <flux:input icon="mail" type="email" name="email" :value="old('email')" :label="__('account.email')" required autocomplete="username" />
        <flux:input icon="key-round" type="password" name="password" :label="__('account.password')" required autocomplete="new-password" viewable />
        <flux:input icon="key-round" type="password" name="password_confirmation" :label="__('account.confirm_password')" required autocomplete="new-password" viewable />

        @if ($needsCaptcha)
            @include('partials.captcha-widget')
        @endif

        <div class="flex items-center justify-end gap-4">
            <flux:link class="text-sm" href="{{ route('login') }}">{{ __('account.already_registered') }}</flux:link>
            <flux:button type="submit" variant="primary">{{ __('account.register') }}</flux:button>
        </div>
    </form>
</x-guest-layout>
