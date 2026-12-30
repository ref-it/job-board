<fieldset>
    <legend>{{ __('account.update_password') }}</legend>
    <div class="p-4 space-y-6">
        <flux:text>{{ __('account.update_password_text') }}</flux:text>

        <form method="post" action="{{ route('password.update') }}" class="space-y-6">
            @csrf
            @method('put')

            <flux:field>
                <flux:label>{{ __('account.current_password') }}</flux:label>
                <flux:input icon="key-round" type="password" name="current_password" autocomplete="current-password" viewable />
                <flux:error bag="updatePassword" name="current_password" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('account.new_password') }}</flux:label>
                <flux:input icon="key-round" type="password" name="password" autocomplete="new-password" viewable />
                <flux:error bag="updatePassword" name="password" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('account.confirm_password') }}</flux:label>
                <flux:input icon="key-round" type="password" name="password_confirmation" autocomplete="new-password" viewable />
                <flux:error bag="updatePassword" name="password_confirmation" />
            </flux:field>

            <div class="flex items-center justify-end gap-4">
                @if (session('status') === 'password-updated')
                    <flux:text x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)">{{ __('account.saved') }}</flux:text>
                @endif
                <flux:button type="submit" variant="primary" icon="save">{{ __('account.save') }}</flux:button>
            </div>
        </form>
    </div>
</fieldset>
