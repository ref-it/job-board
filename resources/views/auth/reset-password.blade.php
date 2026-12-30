<x-guest-layout>
    <flux:heading size="xl" level="1">{{ __('account.reset_password') }}</flux:heading>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <flux:input icon="mail" type="email" name="email" :value="old('email', $request->email)" :label="__('account.email')" required autofocus autocomplete="username" />
        <flux:input icon="key-round" type="password" name="password" :label="__('account.password')" required autocomplete="new-password" viewable />
        <flux:input icon="key-round" type="password" name="password_confirmation" :label="__('account.confirm_password')" required autocomplete="new-password" viewable />

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary" icon="save">{{ __('account.reset_password') }}</flux:button>
        </div>
    </form>
</x-guest-layout>
