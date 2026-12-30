<div class="p-6 sm:px-8 space-y-8">
    <flux:heading size="xl" level="1">{{ __('messages.newsletter_subscribers') }}</flux:heading>

    <div class="flex flex-col lg:flex-row gap-4 lg:items-end">
        <flux:radio.group wire:model.live="status" variant="segmented" :label="__('messages.status')" class="flex-wrap">
            @foreach ($counts as $value => $count)
                <flux:radio :value="$value" :label="__('messages.subscribers_'.$value).' ('.$count.')'" />
            @endforeach
        </flux:radio.group>

        <flux:input icon="search" wire:model.live.debounce.300ms="search" :label="__('messages.search')" :placeholder="__('messages.email_address')" clearable class="lg:max-w-xs lg:ml-auto" />
    </div>

    @if ($subscriptions->isEmpty())
        <flux:callout icon="info" color="yellow" :heading="__('messages.no_subscribers')" />
    @else
        <flux:table :paginate="$subscriptions->hasPages() ? $subscriptions : null">
            <flux:table.columns>
                <flux:table.column>{{ __('messages.email_address') }}</flux:table.column>
                <flux:table.column>{{ __('messages.newsletter_topics') }}</flux:table.column>
                <flux:table.column>{{ __('messages.newsletter_frequency') }}</flux:table.column>
                <flux:table.column>{{ __('messages.status') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('messages.actions') }}</span></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($subscriptions as $subscription)
                    @php $topics = $subscription->topics(); @endphp
                    <flux:table.row :key="$subscription->id">
                        <flux:table.cell class="whitespace-normal!">
                            <div class="font-medium text-zinc-800 dark:text-white break-all">{{ $subscription->email }}</div>
                            <div class="text-sm! text-zinc-500! dark:text-zinc-400!">{{ config('app.locales')[$subscription->locale]['name'] ?? $subscription->locale }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-normal!">
                            @if ($topics['categories'] === [] && $topics['courses'] === [] && ($subscription->languages ?? []) === [])
                                <span class="text-zinc-500 dark:text-zinc-400">{{ __('messages.newsletter_all_offers') }}</span>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($topics['categories'] as $title)
                                        <flux:badge size="sm" color="sky">{{ $title }}</flux:badge>
                                    @endforeach
                                    @foreach ($topics['courses'] as $title)
                                        <flux:badge size="sm">{{ $title }}</flux:badge>
                                    @endforeach
                                    @foreach ($subscription->languages ?? [] as $language)
                                        @if ($details = config('app.locales')[$language] ?? null)
                                            <flux:badge size="sm" color="zinc"><flux:flag :country="$details['flag']" size="xs" class="me-1" />{{ $details['name'] }}</flux:badge>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ __('messages.newsletter_'.$subscription->frequency) }}</flux:table.cell>
                        <flux:table.cell class="whitespace-normal!">
                            @if ($subscription->isConfirmed())
                                <flux:badge size="sm" color="green">{{ __('messages.subscriber_confirmed_at', ['date' => $subscription->confirmed_at->isoFormat('L')]) }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="amber" icon="clock">{{ __('messages.subscriber_unconfirmed', ['date' => $subscription->created_at?->isoFormat('L')]) }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex justify-end">
                                <flux:button size="sm" variant="danger" icon="trash-2" wire:click="confirmDelete({{ $subscription->id }})">{{ __('messages.delete') }}</flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <flux:modal name="delete-subscriber" class="max-w-lg">
        <flux:heading size="lg" class="modal-header">{{ __('messages.delete_subscriber') }}</flux:heading>
        <flux:text>{{ __('messages.delete_subscriber_confirm', ['email' => $deletingSubscription?->email]) }}</flux:text>
        <div class="flex justify-end gap-2 mt-6">
            <flux:modal.close>
                <flux:button icon="x">{{ __('messages.cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button variant="danger" icon="trash-2" wire:click="delete">{{ __('messages.delete') }}</flux:button>
        </div>
    </flux:modal>
</div>
