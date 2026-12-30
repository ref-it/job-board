{{-- the spam protection of App\Livewire\Concerns\WithCaptcha --}}
<fieldset>
    <legend>{{ __('messages.spam_protection') }}</legend>
    <div class="p-4">
        @include('partials.captcha-widget', ['model' => 'captcha'])
    </div>
</fieldset>
