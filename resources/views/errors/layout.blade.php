{{-- error pages within the usual layout, the notice centred in the content area --}}
@component('layouts.app', ['title' => $heading, 'errorTitle' => $heading])
    <div class="min-h-full flex items-center justify-center p-6 sm:px-8">
        <div class="max-w-lg flex flex-col items-center text-center gap-4">
            <flux:icon :name="$icon" class="size-12 text-zinc-400 dark:text-zinc-500" />
            <flux:heading size="xl" level="1">{{ $heading }}</flux:heading>
            <flux:text>{{ $text }}</flux:text>
            <flux:button class="mt-2" icon="house" wire:navigate href="{{ route('start') }}">{{ __('messages.back_to_start') }}</flux:button>
        </div>
    </div>
@endcomponent
