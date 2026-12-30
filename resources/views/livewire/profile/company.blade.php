<form wire:submit="save" class="space-y-4">
    @include('livewire.jobs.partials.company', ['withName' => false])

    <div class="flex justify-end">
        <flux:button type="submit" variant="primary" icon="save">{{ __('messages.save') }}</flux:button>
    </div>
</form>
