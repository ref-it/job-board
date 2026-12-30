<div class="px-6 pt-6 sm:px-8">
    <form wire:submit="save" class="flex flex-col h-full">
        <div class="space-y-8 pb-12">
            {{-- the status of the offer, linked from the confirmation email --}}
            @php
                $jobOffer = $form->jobOffer;
                $status = $jobOffer->status();
            @endphp
            <flux:heading size="xl" level="1">{{ auth('web')->user()?->can('update', $jobOffer) ? __('messages.edit_job_offer') : $jobOffer->title }}</flux:heading>
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-3">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="font-semibold text-zinc-800 dark:text-white">{{ __('messages.status') }}:</span>
                    <flux:badge size="sm" :color="match ($status) {
                        'pending' => 'yellow',
                        'scheduled' => 'sky',
                        'published' => 'green',
                        default => 'zinc',
                    }">{{ __('messages.status_'.$status) }}</flux:badge>
                    <flux:text>{{ __('messages.visible_period', ['from' => $jobOffer->published_from->isoFormat('L'), 'until' => $jobOffer->published_until->isoFormat('L')]) }}</flux:text>
                </div>
                <flux:button size="sm" icon="eye" wire:navigate href="{{ route('jobs.show', $jobOffer) }}" class="sm:ml-auto">{{ __('messages.preview') }}</flux:button>
            </div>

            @can('update', $jobOffer)
                @include('livewire.jobs.partials.form')
            @else
                <flux:callout icon="lock" color="sky" :heading="__('messages.edit_locked')">
                    @if ($contact = config('jobs.notification_email'))
                        <flux:callout.text>
                            {{ __('messages.edit_locked_contact') }}
                            <flux:callout.link href="mailto:{{ $contact }}">{{ $contact }}</flux:callout.link>.
                        </flux:callout.text>
                    @endif
                </flux:callout>
            @endcan
        </div>

        @can('update', $jobOffer)
            <div class="form-footer">
                <flux:button icon="ban" wire:navigate href="{{ route('jobs.mine') }}">
                    {{ __('messages.cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="save">
                    {{ __('messages.save') }}
                </flux:button>
            </div>
        @endcan
    </form>
</div>
