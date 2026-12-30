<div class="p-6 sm:px-8 space-y-8">
    <flux:heading size="xl" level="1">{{ __('messages.organizations') }}</flux:heading>

    <div class="flex flex-col lg:flex-row gap-4 lg:items-end">
        <flux:radio.group wire:model.live="status" variant="segmented" :label="__('messages.status')" class="flex-wrap">
            @foreach ($counts as $value => $count)
                <flux:radio :value="$value" :label="__('messages.organizations_'.$value).' ('.$count.')'" />
            @endforeach
        </flux:radio.group>

        <flux:input icon="search" wire:model.live.debounce.300ms="search" :label="__('messages.search')" :placeholder="__('messages.organizations_search_placeholder')" clearable class="lg:max-w-xs lg:ml-auto" />
    </div>

    @if ($organizations->isEmpty())
        <flux:callout icon="info" color="yellow" :heading="__('messages.no_organizations')" />
    @else
        <flux:table :paginate="$organizations->hasPages() ? $organizations : null">
            <flux:table.columns>
                <flux:table.column>{{ __('messages.organization') }}</flux:table.column>
                <flux:table.column>{{ __('messages.job_offers') }}</flux:table.column>
                <flux:table.column>{{ __('messages.registered_at') }}</flux:table.column>
                <flux:table.column>{{ __('messages.status') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('messages.actions') }}</span></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($organizations as $organization)
                    <flux:table.row :key="$organization->id">
                        <flux:table.cell class="whitespace-normal!">
                            <div class="flex items-center gap-3">
                                @include('livewire.jobs.partials.logo', ['organization' => $organization, 'size' => 'size-10', 'alt' => ''])
                                <div class="min-w-0">
                                    <div class="font-medium text-zinc-800 dark:text-white">{{ $organization->name }}</div>
                                    <div class="text-sm! text-zinc-500! dark:text-zinc-400!">
                                        <a href="mailto:{{ $organization->email }}" class="underline">{{ $organization->email }}</a>
                                        @if ($organization->website)
                                            · <a href="{{ \App\Support\Links::url('website', $organization->website) }}" class="underline" target="_blank" rel="noopener">{{ $organization->website }}</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($organization->job_offers_count > 0)
                                <flux:link wire:navigate href="{{ route('admin.jobs', ['status' => 'all', 'search' => $organization->name]) }}">{{ $organization->job_offers_count }}</flux:link>
                            @else
                                0
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $organization->created_at?->isoFormat('L') }}</flux:table.cell>
                        <flux:table.cell class="whitespace-normal!">
                            @if ($organization->isBlocked())
                                <flux:badge size="sm" color="red" icon="ban">{{ __('messages.blocked') }}</flux:badge>
                                <div class="text-sm! text-zinc-500! dark:text-zinc-400! mt-1">
                                    {{ __('messages.blocked_by', ['name' => $organization->blockedBy->name ?? '–', 'date' => $organization->blocked_at?->isoFormat('L')]) }}
                                </div>
                            @else
                                <flux:badge size="sm" color="green">{{ __('messages.active') }}</flux:badge>
                            @endif
                            @if ($organization->keep_account)
                                <flux:badge size="sm" color="sky" icon="shield-check" class="mt-1">{{ __('messages.kept_account') }}</flux:badge>
                            @elseif ($organization->delete_after)
                                <flux:badge size="sm" color="amber" icon="clock" class="mt-1">{{ __('messages.deletion_pending', ['date' => $organization->delete_after->isoFormat('L')]) }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex justify-end gap-2">
                                @if ($organization->isBlocked())
                                    <flux:button size="sm" icon="lock-open" wire:click="unblock({{ $organization->id }})">{{ __('messages.unblock') }}</flux:button>
                                @else
                                    <flux:button size="sm" variant="danger" icon="ban" wire:click="confirmBlock({{ $organization->id }})">{{ __('messages.block') }}</flux:button>
                                @endif
                                <flux:dropdown align="end">
                                    <flux:button size="sm" icon="ellipsis-vertical" :aria-label="__('messages.actions')" />
                                    <flux:menu>
                                        <flux:menu.item :icon="$organization->keep_account ? 'shield-off' : 'shield-check'" wire:click="toggleKeep({{ $organization->id }})">
                                            {{ $organization->keep_account ? __('messages.allow_deletion') : __('messages.keep_account') }}
                                        </flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <flux:modal name="block-organization" class="max-w-lg">
        <flux:heading size="lg" class="modal-header">{{ __('messages.block_organization') }}</flux:heading>
        <flux:text>{{ __('messages.block_organization_confirm', ['name' => $blockingOrganization?->name]) }}</flux:text>
        <div class="flex justify-end gap-2 mt-6">
            <flux:modal.close>
                <flux:button icon="x">{{ __('messages.cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button variant="danger" icon="ban" wire:click="block">{{ __('messages.block') }}</flux:button>
        </div>
    </flux:modal>
</div>
