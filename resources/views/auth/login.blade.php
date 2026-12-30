<x-guest-layout>
    <flux:heading size="xl" level="1">{{ __('account.log_in') }}</flux:heading>

    @if (session('status'))
        <flux:callout icon="info" color="sky" :heading="session('status')" />
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-6">
        @csrf

        <flux:input icon="mail" type="email" name="email" :value="old('email')" :label="__('account.email')" required autofocus autocomplete="username" />
        <flux:input icon="key-round" type="password" name="password" :label="__('account.password')" required autocomplete="current-password" viewable />
        <flux:checkbox name="remember" :label="__('account.remember_me')" />

        <div class="flex items-center justify-end gap-4">
            @if (Route::has('password.request'))
                <flux:link class="text-sm" href="{{ route('password.request') }}">{{ __('account.forgot_password') }}</flux:link>
            @endif
            <flux:button type="submit" variant="primary" icon="log-in">{{ __('account.log_in') }}</flux:button>
        </div>
    </form>
</x-guest-layout>
