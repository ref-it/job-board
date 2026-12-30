<x-guest-layout>
    <flux:heading size="xl" level="1">{{ __('account.register') }}</flux:heading>

    <form method="POST" action="{{ route('register') }}" class="space-y-6">
        @csrf

        <flux:input icon="user" name="name" :value="old('name')" :label="__('account.name')" required autofocus autocomplete="name" />
        <flux:input icon="mail" type="email" name="email" :value="old('email')" :label="__('account.email')" required autocomplete="username" />
        <flux:input icon="key-round" type="password" name="password" :label="__('account.password')" required autocomplete="new-password" viewable />
        <flux:input icon="key-round" type="password" name="password_confirmation" :label="__('account.confirm_password')" required autocomplete="new-password" viewable />

        @if ($captchaSrc)
            {{-- another image: the address only has to change --}}
            <div class="space-y-4" x-data>
                <div class="flex flex-wrap items-start gap-3">
                    <img x-ref="captcha" src="{{ $captchaSrc }}" alt="Captcha" class="rounded-md border border-zinc-200 dark:border-zinc-700">
                    <flux:button size="sm" icon="refresh-cw" x-on:click="$refs.captcha.src = $refs.captcha.src.split('?')[0] + '?' + Date.now()">{{ __('messages.captcha_refresh') }}</flux:button>
                </div>
                <flux:input name="captcha" :label="__('messages.captcha_placeholder')" required autocomplete="off" />
            </div>
        @endif

        <div class="flex items-center justify-end gap-4">
            <flux:link class="text-sm" href="{{ route('login') }}">{{ __('account.already_registered') }}</flux:link>
            <flux:button type="submit" variant="primary">{{ __('account.register') }}</flux:button>
        </div>
    </form>
</x-guest-layout>
