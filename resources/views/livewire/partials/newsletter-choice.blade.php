{{-- what and how often: shared by subscribing and the settings of a subscription --}}
<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    <flux:pillbox multiple searchable clearable wire:model="categories" :label="__('messages.job_categories')" :placeholder="$categoryOptions->isEmpty() ? __('messages.no_categories_yet') : __('messages.any')" :disabled="$categoryOptions->isEmpty()">
        @foreach ($categoryOptions as $option)
            <flux:pillbox.option :value="(string) $option->id">{{ $option->translatedTitle() }}</flux:pillbox.option>
        @endforeach
    </flux:pillbox>

    <flux:pillbox multiple searchable clearable wire:model="courses" :label="__('messages.job_courses')" :placeholder="$courseOptions->isEmpty() ? __('messages.no_courses_yet') : __('messages.any')" :disabled="$courseOptions->isEmpty()">
        @foreach ($courseOptions as $option)
            <flux:pillbox.option :value="(string) $option->id">{{ $option->translatedTitle() }}</flux:pillbox.option>
        @endforeach
    </flux:pillbox>

    <flux:pillbox multiple searchable clearable wire:model="languages" :label="__('messages.job_languages')" :placeholder="__('messages.any')">
        @foreach ($languageOptions as $value => $language)
            <flux:pillbox.option :value="$value">
                <span class="inline-flex items-center gap-2" lang="{{ $value }}"><flux:flag :country="$language['flag']" size="xs" />{{ $language['name'] }}</span>
            </flux:pillbox.option>
        @endforeach
    </flux:pillbox>
</div>
<flux:text class="text-sm">{{ __('messages.newsletter_topics_hint') }}</flux:text>

<flux:radio.group wire:model="frequency" :label="__('messages.newsletter_frequency')" variant="segmented" class="max-w-md">
    @foreach (\App\Models\NewsletterSubscription::FREQUENCIES as $option)
        <flux:radio :value="$option" :label="__('messages.newsletter_'.$option)" />
    @endforeach
</flux:radio.group>
