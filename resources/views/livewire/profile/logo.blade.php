<fieldset>
    <legend>{{ __('messages.logo') }}</legend>
    <div class="p-4 space-y-6" x-data="logoCropper">
        <flux:text>{{ __('messages.logo_text') }}</flux:text>

        @if ($upload && ! $errors->has('upload') && $upload->isPreviewable())
            <cropper-canvas wire:key="logo-cropper" x-ref="canvas" x-init="initCropper()" background class="h-[18rem] rounded-lg overflow-hidden">
                <cropper-image src="{{ $upload->temporaryUrl() }}" alt="{{ __('messages.logo_crop') }}"></cropper-image>
                <cropper-shade hidden></cropper-shade>
                <cropper-handle action="select" plain></cropper-handle>
                <cropper-selection x-ref="selection" initial-coverage="0.8" aspect-ratio="1" movable resizable>
                    <cropper-grid role="grid" bordered covered></cropper-grid>
                    <cropper-crosshair centered></cropper-crosshair>
                    <cropper-handle action="move" theme-color="rgba(255, 255, 255, 0.35)"></cropper-handle>
                    <cropper-handle action="ne-resize"></cropper-handle>
                    <cropper-handle action="nw-resize"></cropper-handle>
                    <cropper-handle action="se-resize"></cropper-handle>
                    <cropper-handle action="sw-resize"></cropper-handle>
                </cropper-selection>
            </cropper-canvas>

            <div class="flex justify-end gap-2">
                <flux:button icon="ban" wire:click="cancelUpload">{{ __('account.cancel') }}</flux:button>
                <flux:button variant="primary" icon="save" x-bind:disabled="saving" @click="save()">{{ __('account.save') }}</flux:button>
            </div>
        @else
            <div class="flex flex-col sm:flex-row gap-6 sm:items-center">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ __('messages.logo_of', ['name' => $organizationName]) }}" class="size-32 shrink-0 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white object-contain">
                @endif

                <div class="flex-1 space-y-2">
                    <flux:file-upload wire:model="upload" accept="image/jpeg,image/png,image/webp" :label="__('messages.logo_file')">
                        <flux:file-upload.dropzone :heading="__('messages.logo_drop')" text="JPEG, PNG, WebP · max. 5 MB" inline />
                    </flux:file-upload>
                    <flux:error name="upload" />
                </div>
            </div>

            @if ($logoUrl)
                <div class="flex justify-end">
                    <flux:button variant="danger" icon="trash-2" wire:click="deleteLogo" wire:confirm="{{ __('messages.logo_delete_confirm') }}">{{ __('messages.logo_delete') }}</flux:button>
                </div>
            @endif
        @endif
    </div>
</fieldset>
