{{-- The ALTCHA widget, see App\Support\Captcha: solves a challenge while the form
     around it is sent, as field "captcha" or ($model) as property of the Livewire component --}}
<div class="space-y-2">
    <div wire:ignore x-data="captcha" x-on:submit.document.capture="renew($event)" x-on:captcha-reset.window="reset()">
        <altcha-widget
            x-ref="widget"
            name="captcha"
            auto="onsubmit"
            challenge="{{ route('captcha.challenge', absolute: false) }}"
            language="{{ app()->getLocale() }}"
            @isset($model) x-on:statechange="$wire.{{ $model }} = $event.detail.payload ?? ''" @endisset
        ></altcha-widget>
        <noscript>{{ __('messages.captcha_javascript') }}</noscript>
    </div>
    <flux:text class="text-sm">{{ __('messages.captcha_hint') }}</flux:text>
    <flux:error name="captcha" />
</div>
