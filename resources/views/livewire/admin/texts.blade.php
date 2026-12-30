<div class="px-6 pt-6 sm:px-8">
    <form wire:submit="save" class="flex flex-col h-full">
        <div class="space-y-8 pb-12">
            <flux:heading size="xl" level="1">{{ $heading }}</flux:heading>

            @foreach ($texts as $key => $content)
                <fieldset wire:key="text-{{ $key }}">
                    <legend>{{ __('messages.text_'.$key) }}</legend>
                    <div class="p-4">
                        <flux:tab.group>
                            <flux:tabs scrollable scrollable:fade>
                                <flux:tab name="{{ $key }}-de">{{ __('messages.german') }}</flux:tab>
                                <flux:tab name="{{ $key }}-en">{{ __('messages.english') }}</flux:tab>
                            </flux:tabs>

                            <flux:tab.panel name="{{ $key }}-de">
                                <flux:editor
                                    wire:model="texts.{{ $key }}.de"
                                    :aria-label="__('messages.text_'.$key).' ('.__('messages.german').')'"
                                    toolbar="heading | bold italic underline strike | bullet ordered blockquote | link"
                                    class="**:data-[slot=content]:min-h-[15rem]!"
                                />
                            </flux:tab.panel>
                            <flux:tab.panel name="{{ $key }}-en">
                                <flux:editor
                                    wire:model="texts.{{ $key }}.en"
                                    :aria-label="__('messages.text_'.$key).' ('.__('messages.english').')'"
                                    toolbar="heading | bold italic underline strike | bullet ordered blockquote | link"
                                    class="**:data-[slot=content]:min-h-[15rem]!"
                                />
                                <flux:description class="mt-2">{{ __('messages.english_fallback') }}</flux:description>
                            </flux:tab.panel>
                        </flux:tab.group>
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="form-footer">
            <flux:button type="submit" variant="primary" icon="save">{{ __('messages.save') }}</flux:button>
        </div>
    </form>
</div>
