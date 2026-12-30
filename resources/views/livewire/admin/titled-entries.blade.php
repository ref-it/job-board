<div class="p-6 sm:px-8 space-y-8">
    <div class="flex flex-col md:flex-row gap-4">
        <flux:heading size="xl" level="1">{{ $heading }}</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="add" class="md:ml-auto">{{ __('messages.add_entry', ['name' => $singular]) }}</flux:button>
    </div>

    @if ($entries->isEmpty())
        <flux:callout icon="info" color="yellow" :heading="__('messages.no_entries_yet')" />
    @else
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('messages.title_de') }}</flux:table.column>
                <flux:table.column>{{ __('messages.title_en') }}</flux:table.column>
                <flux:table.column>{{ __('messages.job_offers') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('messages.actions') }}</span></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($entries as $entry)
                    <flux:table.row :key="$entry['id']">
                        <flux:table.cell class="whitespace-normal!">{{ $entry['de'] }}</flux:table.cell>
                        <flux:table.cell class="whitespace-normal!">
                            @if ($entry['en'] !== '')
                                {{ $entry['en'] }}
                            @else
                                <span class="text-zinc-400! dark:text-zinc-500!">{{ __('messages.not_translated') }}</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $entry['usage'] }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex justify-end gap-2">
                                <flux:button size="sm" icon="pencil" wire:click="edit({{ $entry['id'] }})">{{ __('messages.edit') }}</flux:button>
                                <flux:button size="sm" variant="danger" icon="trash-2" wire:click="confirmDelete({{ $entry['id'] }})" :aria-label="__('messages.delete').': '.$entry['de']" />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <flux:modal name="titled-entry" class="max-w-lg w-full">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg" class="modal-header">
                {{ $editing === null ? __('messages.add_entry', ['name' => $singular]) : __('messages.edit_entry', ['name' => $singular]) }}
            </flux:heading>
            <flux:input wire:model="titleDe" :label="__('messages.title_de').' *'" autofocus />
            <flux:input wire:model="titleEn" :label="__('messages.title_en')" :description:trailing="__('messages.english_title_fallback')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button icon="ban">{{ __('messages.cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" icon="save">{{ __('messages.save') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-titled-entry" class="max-w-lg">
        <flux:heading size="lg" class="modal-header">{{ __('messages.delete_entry', ['name' => $singular]) }}</flux:heading>
        <flux:text>
            {{ $deletingUsage > 0 ? trans_choice('messages.delete_entry_used', $deletingUsage, ['count' => $deletingUsage]) : __('messages.delete_entry_confirm') }}
        </flux:text>
        <div class="flex justify-end gap-2 mt-6">
            <flux:modal.close>
                <flux:button icon="ban">{{ __('messages.cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button variant="danger" icon="trash-2" wire:click="delete">{{ __('messages.delete') }}</flux:button>
        </div>
    </flux:modal>
</div>
