{{-- after an administrator blocked the organisation that was logged in --}}
@if (session()->pull('account_blocked'))
    <div class="{{ $class ?? '' }}">
        <flux:callout icon="ban" color="red" :heading="__('messages.account_blocked')" />
    </div>
@endif
