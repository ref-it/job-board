{{--
    The map of the place of a job offer, see jobMap in resources/js/app.js
    $marker: [longitude, latitude], $label: of the map
--}}
@php
    $options = [
        'style' => config('jobs.map.style'),
        // the region around the place
        'zoom' => 5,
        'marker' => $marker,
        'language' => app()->getLocale(),
        'locale' => [
            'Map.Title' => $label,
            'Marker.Title' => __('messages.map_marker'),
            'NavigationControl.ZoomIn' => __('messages.map_zoom_in'),
            'NavigationControl.ZoomOut' => __('messages.map_zoom_out'),
            'AttributionControl.ToggleAttribution' => __('messages.map_attribution'),
            'CooperativeGesturesHandler.WindowsHelpText' => __('messages.map_help_ctrl'),
            'CooperativeGesturesHandler.MacHelpText' => __('messages.map_help_cmd'),
            'CooperativeGesturesHandler.MobileHelpText' => __('messages.map_help_touch'),
        ],
    ];
@endphp
<div x-data="jobMap(@js($options))">
    {{-- nothing is loaded from the map service before the visitor agrees --}}
    <div x-show="!loaded" class="min-h-56 p-4 flex flex-col items-center justify-center gap-3 text-center bg-zinc-100 dark:bg-zinc-800">
        <flux:icon.map class="size-8 text-zinc-400 dark:text-zinc-500" />
        <flux:text class="text-sm">
            {{ __('messages.map_consent', ['provider' => config('jobs.map.provider') ?: parse_url((string) config('jobs.map.style'), PHP_URL_HOST)]) }}
            @if (filled(config('jobs.map.privacy_url')))
                <span class="block mt-1"><flux:link href="{{ config('jobs.map.privacy_url') }}" target="_blank" rel="noopener noreferrer">{{ __('messages.map_privacy') }}</flux:link></span>
            @endif
        </flux:text>
        <flux:button size="sm" icon="map" class="mt-2" x-on:click="load()">{{ __('messages.map_load') }}</flux:button>
        <flux:checkbox x-model="always" :label="__('messages.map_always')" />
    </div>
    <div x-show="loaded" x-cloak>
        <div wire:ignore x-ref="map" class="h-56 w-full bg-zinc-100 dark:bg-zinc-800"></div>
        <div x-show="always" class="px-4 py-2 text-xs">
            <flux:link as="button" variant="subtle" x-on:click="forget()" class="text-xs!">{{ __('messages.map_forget') }}</flux:link>
        </div>
    </div>
</div>
