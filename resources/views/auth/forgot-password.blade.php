<x-guest-layout>
    <flux:heading size="xl" level="1">{{ __('account.forgot_password') }}</flux:heading>
    <flux:text>{{ __('account.forgot_password_text') }}</flux:text>

    @if (session('status'))
        <flux:callout icon="info" color="sky" :heading="session('status')" />
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
        @csrf

        <flux:input icon="mail" type="email" name="email" :value="old('email')" :label="__('account.email')" required autofocus />

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary" icon="send">{{ __('account.send_reset_link') }}</flux:button>
        </div>
    </form>
</x-guest-layout>
