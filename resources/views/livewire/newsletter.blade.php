<div class="p-6 sm:px-8 space-y-8">
    <div class="space-y-2">
        <flux:heading size="xl" level="1">{{ __('messages.newsletter') }}</flux:heading>
        <flux:text>{{ __('messages.newsletter_intro') }}</flux:text>
    </div>

    @if ($requested)
        <flux:callout icon="mail" color="green" :heading="__('messages.newsletter_requested_heading')">
            <flux:callout.text>{{ __('messages.newsletter_requested', ['email' => $email]) }}</flux:callout.text>
        </flux:callout>
    @else
        <form wire:submit="subscribe" class="space-y-6">
            <fieldset>
                <legend>{{ __('messages.newsletter_subscribe') }}</legend>
                <div class="p-4 space-y-6">
                    <flux:input icon="mail" type="email" wire:model="email" :label="__('messages.email_address').' *'" autocomplete="email" required />
                    @include('livewire.partials.newsletter-choice')
                </div>
            </fieldset>

            @if ($this->needsCaptcha())
                @include('partials.captcha')
            @endif

            <flux:text class="text-sm">
                {{ __('messages.newsletter_privacy') }}
                <flux:link wire:navigate href="{{ route('privacy') }}">{{ __('messages.text_privacy') }}</flux:link>.
            </flux:text>

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" icon="send">{{ __('messages.newsletter_subscribe') }}</flux:button>
            </div>
        </form>
    @endif
</div>
