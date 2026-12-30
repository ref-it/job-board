<div class="p-6 sm:px-8 space-y-8">
    <flux:heading size="xl" level="1">{{ __('messages.job_offers') }}</flux:heading>

    <div class="flex flex-col lg:flex-row gap-4 lg:items-end">
        <flux:radio.group wire:model.live="status" variant="segmented" :label="__('messages.status')" class="flex-wrap">
            @foreach ($counts as $value => $count)
                <flux:radio :value="$value" :label="__('messages.status_'.$value).' ('.$count.')'" />
            @endforeach
            <flux:radio value="all" :label="__('messages.all')" />
        </flux:radio.group>

        <flux:input icon="search" wire:model.live.debounce.300ms="search" :placeholder="__('messages.search_placeholder')" clearable class="lg:max-w-xs lg:ml-auto" />
    </div>

    @if ($jobOffers->isEmpty())
        <flux:callout icon="info" color="yellow" :heading="__('messages.no_job_offers_in_status')" />
    @else
        <flux:table :paginate="$jobOffers->hasPages() ? $jobOffers : null">
            <flux:table.columns>
                <flux:table.column>{{ __('messages.job_offer') }}</flux:table.column>
                <flux:table.column>{{ __('messages.visibility') }}</flux:table.column>
                <flux:table.column>{{ __('messages.status') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('messages.actions') }}</span></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($jobOffers as $jobOffer)
                    @php $status = $jobOffer->status(); @endphp
                    <flux:table.row :key="$jobOffer->id">
                        <flux:table.cell class="whitespace-normal!">
                            <div class="flex items-center gap-3">
                                @include('livewire.jobs.partials.logo', ['organization' => $jobOffer->organization, 'size' => 'size-10', 'alt' => ''])
                                <div class="min-w-0">
                                    <flux:flag :country="$jobOffer->languageDetails()['flag']" size="xs" class="inline-block align-middle me-1" :alt="$jobOffer->languageDetails()['name']" /><flux:link wire:navigate href="{{ route('jobs.show', $jobOffer) }}" lang="{{ $jobOffer->language }}">{{ $jobOffer->title }}</flux:link>
                                    @if ($jobOffer->featured)
                                        <flux:badge size="sm" color="sky" class="ml-1">{{ __('messages.featured') }}</flux:badge>
                                    @endif
                                    <div class="text-sm! text-zinc-500! dark:text-zinc-400!">
                                        {{ $jobOffer->organization?->name }}
                                        @if ($jobOffer->organization?->isBlocked())
                                            <flux:badge size="sm" color="red" icon="ban" class="ml-1">{{ __('messages.blocked') }}</flux:badge>
                                        @endif
                                        @if ($jobOffer->organization)
                                            · <a href="mailto:{{ $jobOffer->organization->email }}" class="underline">{{ $jobOffer->organization->email }}</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">
                            {{ $jobOffer->published_from->isoFormat('L') }} &ndash; {{ $jobOffer->published_until->isoFormat('L') }}
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-normal!">
                            <flux:badge size="sm" :color="match ($status) {
                                'pending' => 'yellow',
                                'scheduled' => 'sky',
                                'published' => 'green',
                                default => 'zinc',
                            }">{{ __('messages.status_'.$status) }}</flux:badge>
                            @if ($jobOffer->approved && $jobOffer->approvedBy)
                                <div class="text-sm! text-zinc-500! dark:text-zinc-400! mt-1">{{ __('messages.approved_by', ['name' => $jobOffer->approvedBy->name, 'date' => $jobOffer->approved_at?->isoFormat('L')]) }}</div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex justify-end gap-2">
                                @unless ($jobOffer->approved)
                                    <flux:button size="sm" variant="primary" icon="check" wire:click="approve({{ $jobOffer->id }}, '{{ $jobOffer->reviewVersion() }}')">{{ __('messages.approve') }}</flux:button>
                                @endunless
                                <flux:dropdown align="end">
                                    <flux:button size="sm" icon="ellipsis-vertical" :aria-label="__('messages.actions')" />
                                    <flux:menu>
                                        <flux:menu.item icon="eye" wire:navigate href="{{ route('jobs.show', $jobOffer) }}">{{ __('messages.preview') }}</flux:menu.item>
                                        <flux:menu.item icon="star" wire:click="toggleFeatured({{ $jobOffer->id }})">
                                            {{ $jobOffer->featured ? __('messages.unfeature') : __('messages.feature') }}
                                        </flux:menu.item>
                                        @if ($jobOffer->approved)
                                            <flux:menu.item icon="ban" wire:click="revokeApproval({{ $jobOffer->id }})">{{ __('messages.revoke_approval') }}</flux:menu.item>
                                        @endif
                                        <flux:menu.separator />
                                        <flux:menu.item variant="danger" icon="trash-2" wire:click="confirmDelete({{ $jobOffer->id }})">{{ __('messages.delete') }}</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <flux:modal name="admin-delete-job-offer" class="max-w-lg">
        <flux:heading size="lg" class="modal-header">{{ __('messages.delete_job_offer') }}</flux:heading>
        <flux:text>{{ __('messages.delete_job_offer_admin_confirm') }}</flux:text>
        <div class="flex justify-end gap-2 mt-6">
            <flux:modal.close>
                <flux:button icon="ban">{{ __('messages.cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button variant="danger" icon="trash-2" wire:click="delete">{{ __('messages.delete') }}</flux:button>
        </div>
    </flux:modal>
</div>
