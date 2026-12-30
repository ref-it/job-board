<x-guest-layout>
    <flux:heading size="xl" level="1">{{ __('account.verify_email') }}</flux:heading>
    <flux:text>{{ __('account.verify_email_text') }}</flux:text>

    @if (session('status') == 'verification-link-sent')
        <flux:callout icon="check" color="green" :heading="__('account.verification_link_sent_registration')" />
    @endif

    <div class="flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <flux:button type="submit" variant="primary" icon="send">{{ __('account.resend_verification') }}</flux:button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <flux:button type="submit" variant="ghost" icon="log-out">{{ __('account.log_out') }}</flux:button>
        </form>
    </div>
</x-guest-layout>
