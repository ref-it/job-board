{{-- the company data of an organisation, shared by submitting without an account and the profile --}}
<fieldset>
    <legend>{{ __('messages.company') }}</legend>
    <div class="p-4 space-y-6">
        @if ($withName ?? true)
            <flux:input icon="building-2" wire:model="company.name" :label="__('messages.company_name') . ' *'" />
        @endif

        <flux:editor
            wire:model="company.description"
            :label="__('messages.company_description') . ' *'"
            toolbar="heading | bold italic underline strike | bullet ordered blockquote | link"
            class="**:data-[slot=content]:min-h-[12rem]!"
        />

        <div class="grid lg:grid-cols-2 gap-6">
            @foreach (['website', 'linkedin', 'xing', 'instagram', 'mastodon'] as $field)
                <flux:field>
                    <flux:label>{{ __('messages.company_' . $field) }}</flux:label>
                    <flux:input.group>
                        <flux:input.group.prefix>{{ App\Support\Links::PREFIXES[$field] }}</flux:input.group.prefix>
                        <flux:input wire:model.live.blur="company.{{ $field }}" data-link-prefix="{{ App\Support\Links::PREFIXES[$field] }}" :aria-label="__('messages.company_' . $field)" />
                    </flux:input.group>
                    <flux:error name="company.{{ $field }}" />
                </flux:field>
            @endforeach
        </div>
    </div>
</fieldset>
