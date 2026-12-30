{{-- the image captcha of App\Livewire\Concerns\WithCaptcha --}}
<fieldset>
    <legend>{{ __('messages.spam_protection') }}</legend>
    <div class="p-4 space-y-4">
        <div class="flex flex-wrap items-start gap-3">
            <img src="{{ $captchaSrc }}" alt="Captcha" class="rounded-md border border-zinc-200 dark:border-zinc-700">
            <flux:button size="sm" icon="refresh-cw" wire:click="refreshCaptcha">{{ __('messages.captcha_refresh') }}</flux:button>
        </div>
        <flux:input wire:model="captcha" :label="__('messages.captcha_placeholder')" :aria-label="__('messages.captcha_placeholder')" autocomplete="off" />
    </div>
</fieldset>
