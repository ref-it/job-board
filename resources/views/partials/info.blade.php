{{-- rendered outside of the header dropdown: a modal inside the closed popover would stay hidden --}}
<flux:modal name="info" class="max-w-lg">
    <flux:heading size="lg" class="modal-header">{{ config('app.name') }}</flux:heading>
    <div class="text-center">
        <h3 class="text-xl font-bold text-zinc-800 dark:text-white">{{ config('app.name') }}</h3>
        <div class="mt-6">
            <p class="text-zinc-800 dark:text-white mb-2">&copy; 2025 &ndash; {{ date('Y') }} Marc Schlagenhauf</p>
            <p class="text-zinc-800 dark:text-white">{{ __('messages.licensed_under') }} <flux:link href="https://eupl.eu/1.2/{{ app()->getLocale() === 'de' ? 'de' : 'en' }}/" target="_blank" rel="noopener noreferrer">EUPL 1.2</flux:link>.</p>
        </div>
        <div class="space-y-2 bg-zinc-100 dark:bg-zinc-800 border-t border-zinc-200 dark:border-zinc-700 -mx-6 -mb-6 px-6 py-4 mt-8">
            <div class="flex flex-wrap gap-2 justify-center">
                <flux:button size="sm" icon="external-link" href="https://github.com/ref-it/job-board" target="_blank" rel="noopener noreferrer">{{ __('messages.source_code') }}</flux:button>
            </div>
        </div>
    </div>
</flux:modal>
