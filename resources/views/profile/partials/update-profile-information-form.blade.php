<fieldset>
    <legend>{{ __('account.profile_information') }}</legend>
    <div class="p-4 space-y-6">
        <flux:text>{{ __('account.profile_information_text') }}</flux:text>

        <form id="send-verification" method="post" action="{{ route('verification.send') }}">
            @csrf
        </form>

        <form method="post" action="{{ route('profile.update') }}" class="space-y-6">
            @csrf
            @method('patch')

            <flux:input icon="user" name="name" :value="old('name', $user->name)" :label="__('account.name')" required autofocus autocomplete="name" />

            <div>
                <flux:input icon="mail" type="email" name="email" :value="old('email', $user->email)" :label="__('account.email')" required autocomplete="username" />

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <flux:text class="mt-2">
                        {{ __('account.email_unverified') }}
                        <flux:link as="button" type="submit" form="send-verification" class="text-sm">{{ __('account.resend_verification_link') }}</flux:link>
                    </flux:text>

                    @if (session('status') === 'verification-link-sent')
                        <flux:text class="mt-2 font-medium text-green-600! dark:text-green-400!">
                            {{ __('account.verification_link_sent') }}
                        </flux:text>
                    @endif
                @endif
            </div>

            <flux:input icon="key-round" type="password" name="email_password" :label="__('account.current_password')" :description:trailing="__('account.email_password_hint')" autocomplete="current-password" viewable />

            <div class="flex items-center justify-end gap-4">
                @if (session('status') === 'profile-updated')
                    <flux:text x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)">{{ __('account.saved') }}</flux:text>
                @endif
                <flux:button type="submit" variant="primary" icon="save">{{ __('account.save') }}</flux:button>
            </div>
        </form>
    </div>
</fieldset>
