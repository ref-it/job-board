<fieldset>
    <legend>{{ __('account.delete_account') }}</legend>
    <div class="p-4 space-y-6">
        <flux:text>{{ __('account.delete_account_text') }}</flux:text>

        <div class="flex justify-end">
            <flux:modal.trigger name="confirm-user-deletion">
                <flux:button variant="danger" icon="trash-2">{{ __('account.delete_account') }}</flux:button>
            </flux:modal.trigger>
        </div>
    </div>
</fieldset>

<flux:modal name="confirm-user-deletion" class="max-w-lg">
    <form method="post" action="{{ route('profile.destroy') }}" class="space-y-6">
        @csrf
        @method('delete')

        <flux:heading size="lg" class="modal-header">{{ __('account.delete_account') }}</flux:heading>

        <flux:text class="font-semibold">{{ __('account.delete_account_confirm') }}</flux:text>
        <flux:text>{{ __('account.delete_account_confirm_text') }}</flux:text>

        <flux:field>
            <flux:label class="sr-only">{{ __('account.password') }}</flux:label>
            <flux:input icon="key-round" type="password" name="password" :placeholder="__('account.password')" viewable />
            <flux:error bag="userDeletion" name="password" />
        </flux:field>

        <div class="flex justify-end gap-2">
            <flux:modal.close>
                <flux:button icon="ban">{{ __('account.cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button type="submit" variant="danger" icon="trash-2">{{ __('account.delete_account') }}</flux:button>
        </div>
    </form>
</flux:modal>

@if ($errors->userDeletion->isNotEmpty())
    {{-- reopen the dialog so the validation error is visible --}}
    <div x-init="$flux.modal('confirm-user-deletion').show()"></div>
@endif
