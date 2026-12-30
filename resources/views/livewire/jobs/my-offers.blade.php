<div class="p-6 sm:px-8 space-y-8">
    <div class="flex flex-col md:flex-row">
        <flux:heading size="xl" level="1">{{ __('messages.my_job_offers') }}</flux:heading>
        <div class="flex mt-4 md:mt-0 md:ml-auto">
            <flux:button variant="primary" icon="file-plus" wire:navigate href="{{ route('jobs.submit') }}">
                {{ __('messages.submit_job') }}
            </flux:button>
        </div>
    </div>

    @if (session('status'))
        <flux:callout icon="check" color="green" :heading="session('status')" />
    @endif

    @if ($jobOffers->isEmpty())
        <div class="flex flex-col items-center py-12 text-center text-zinc-500 dark:text-zinc-400">
            <flux:icon.briefcase-business class="size-12 mb-4" />
            <p>{{ __('messages.no_job_offers_yet') }}</p>
        </div>
    @else
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('messages.job_title') }}</flux:table.column>
                <flux:table.column>{{ __('messages.visibility') }}</flux:table.column>
                <flux:table.column>{{ __('messages.status') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('messages.actions') }}</span></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($jobOffers as $jobOffer)
                    <flux:table.row :key="$jobOffer->id">
                        <flux:table.cell><flux:link wire:navigate href="{{ route('jobs.show', $jobOffer) }}" lang="{{ $jobOffer->language }}">{{ $jobOffer->title }}</flux:link></flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            {{ $jobOffer->published_from->isoFormat('L') }} &ndash; {{ $jobOffer->published_until->isoFormat('L') }}
                        </flux:table.cell>
                        <flux:table.cell>
                            @php $status = $jobOffer->status(); @endphp
                            <flux:badge size="sm" :color="match ($status) {
                                'pending' => 'yellow',
                                'scheduled' => 'sky',
                                'published' => 'green',
                                default => 'zinc',
                            }">{{ __('messages.status_' . $status) }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="flex justify-end gap-2">
                            @can('update', $jobOffer)
                                <flux:button size="sm" variant="primary" icon="pencil" wire:navigate href="{{ route('jobs.edit', $jobOffer) }}">{{ __('messages.edit') }}</flux:button>
                            @else
                                <flux:button size="sm" icon="info" wire:navigate href="{{ route('jobs.edit', $jobOffer) }}">{{ __('messages.status') }}</flux:button>
                            @endcan
                            <flux:button size="sm" variant="danger" icon="trash-2" wire:click="confirmDelete({{ $jobOffer->id }})" :aria-label="__('messages.delete')" />
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <flux:modal name="delete-job-offer" class="max-w-lg">
        <flux:heading size="lg" class="modal-header">{{ __('messages.delete_job_offer') }}</flux:heading>
        <flux:text>{{ __('messages.delete_job_offer_confirm') }}</flux:text>
        <div class="flex justify-end gap-2 mt-6">
            <flux:modal.close>
                <flux:button icon="ban">{{ __('messages.cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button variant="danger" icon="trash-2" wire:click="delete">{{ __('messages.delete') }}</flux:button>
        </div>
    </flux:modal>
</div>
