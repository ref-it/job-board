<div class="px-6 pt-6 sm:px-8">
    <form wire:submit="save" class="flex flex-col h-full">
        <div class="space-y-8 pb-12">
            <flux:heading size="xl" level="1">{{ __('messages.new_job') }}</flux:heading>

            @guest('web')
                <flux:callout icon="user-plus" color="zinc">
                    <flux:callout.heading>{{ __('messages.submit_without_account') }}</flux:callout.heading>
                    <flux:callout.text>
                        {{ __('messages.submit_without_account_text') }}
                        <flux:callout.link href="{{ route('login') }}">{{ __('messages.submit_login_instead') }}</flux:callout.link>
                    </flux:callout.text>
                </flux:callout>

                {{-- the account comes first: it is what the offer is managed with --}}
                <fieldset>
                    <legend>{{ __('messages.account') }}</legend>
                    <div class="p-4">
                        <flux:input icon="mail" type="email" wire:model.live.blur="accountEmail" :label="__('messages.account_email') . ' *'" :description:trailing="__('messages.account_email_hint')" autocomplete="email" />
                    </div>
                </fieldset>
            @else
                <flux:callout icon="building-2" color="zinc">
                    <flux:callout.text>
                        {{ __('messages.company_from_profile', ['name' => auth('web')->user()->name]) }}
                        <flux:callout.link wire:navigate href="{{ route('profile.edit') }}">{{ __('messages.profile') }}</flux:callout.link>
                    </flux:callout.text>
                </flux:callout>
            @endguest

            @include('livewire.jobs.partials.form')

            @guest('web')
                @include('livewire.jobs.partials.company')
            @endguest

            @if ($needsCaptcha)
                @include('partials.captcha')
            @endif
        </div>

        <div class="form-footer">
            <flux:button type="submit" variant="primary" icon="send">
                {{ __('messages.submit') }}
            </flux:button>
        </div>
    </form>
</div>
