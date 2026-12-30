<div class="p-6 sm:px-8 space-y-8">
    <div class="space-y-2">
        <flux:heading size="xl" level="1">{{ __('messages.newsletter_settings') }}</flux:heading>
        @if ($subscription)
            <flux:text>{{ __('messages.newsletter_settings_for', ['email' => $subscription->email]) }}</flux:text>
        @endif
    </div>

    @if (session('status'))
        <flux:callout icon="check" color="green" :heading="session('status')" />
    @endif

    @if ($unsubscribed)
        <flux:callout icon="check" color="green" :heading="__('messages.newsletter_unsubscribed')">
            <x-slot name="actions">
                <flux:button wire:navigate href="{{ route('newsletter') }}">{{ __('messages.newsletter_subscribe') }}</flux:button>
            </x-slot>
        </flux:callout>
    @else
        {{-- opened through the link at the bottom of the emails: asked first,
             a mere visit (e.g. by a link scanner) unsubscribes nobody --}}
        @if ($unsubscribing)
            <flux:callout icon="mail" color="amber" :heading="__('messages.newsletter_unsubscribe_question')">
                <flux:callout.text>{{ __('messages.newsletter_unsubscribe_alternative') }}</flux:callout.text>
                <x-slot name="actions">
                    <flux:button variant="danger" icon="log-out" wire:click="unsubscribe">{{ __('messages.newsletter_unsubscribe') }}</flux:button>
                </x-slot>
            </flux:callout>
        @endif

        <form wire:submit="save" class="space-y-6">
            <fieldset>
                <legend>{{ __('messages.newsletter_choice') }}</legend>
                <div class="p-4 space-y-6">
                    @include('livewire.partials.newsletter-choice')

                    <flux:select variant="listbox" wire:model="locale" :label="__('messages.newsletter_language')" class="max-w-xs">
                        @foreach (config('app.locales') as $value => $language)
                            <flux:select.option :value="$value">
                                <span class="inline-flex items-center gap-2" lang="{{ $value }}"><flux:flag :country="$language['flag']" size="xs" />{{ $language['name'] }}</span>
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            </fieldset>

            <div class="flex flex-wrap items-center justify-between gap-4">
                @unless ($unsubscribing)
                    <flux:button variant="ghost" icon="log-out" wire:click="unsubscribe" wire:confirm="{{ __('messages.newsletter_unsubscribe_question') }}">{{ __('messages.newsletter_unsubscribe') }}</flux:button>
                @endunless
                <flux:button type="submit" variant="primary" icon="save" class="ms-auto">{{ __('messages.save') }}</flux:button>
            </div>
        </form>
    @endif
</div>
