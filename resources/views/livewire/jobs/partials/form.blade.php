{{-- the fields of a job offer, shared by submitting and editing --}}
<fieldset>
    <legend>{{ __('messages.job_offer') }}</legend>
    <div class="p-4 space-y-6">
        <flux:input icon="briefcase-business" wire:model.live.blur="form.title" :label="__('messages.job_title') . ' *'" autofocus />

        <flux:radio.group wire:model="form.language" variant="segmented" :label="__('messages.job_language') . ' *'" class="w-fit">
            @foreach (config('app.locales') as $locale => $language)
                <flux:radio :value="$locale">
                    <span class="inline-flex items-center gap-2" lang="{{ $locale }}"><flux:flag :country="$language['flag']" size="xs" />{{ $language['name'] }}</span>
                </flux:radio>
            @endforeach
        </flux:radio.group>

        <flux:editor
            wire:model="form.description"
            :label="__('messages.job_description') . ' *'"
            toolbar="heading | bold italic underline strike | bullet ordered blockquote | link"
            class="**:data-[slot=content]:min-h-[12rem]!"
        />

        <div class="grid lg:grid-cols-2 gap-6">
            <flux:pillbox multiple searchable clearable wire:model="form.categories" :label="__('messages.job_categories') . ($categories->isNotEmpty() ? ' *' : '')" :placeholder="__('messages.select_categories')" :disabled="$categories->isEmpty()">
                @foreach ($categories as $category)
                    <flux:pillbox.option :value="$category->id">{{ $category->translatedTitle() }}</flux:pillbox.option>
                @endforeach
            </flux:pillbox>

            <flux:pillbox multiple searchable clearable wire:model="form.courses" :label="__('messages.job_courses') . ($courses->isNotEmpty() ? ' *' : '')" :placeholder="__('messages.select_courses')" :disabled="$courses->isEmpty()">
                @foreach ($courses as $course)
                    <flux:pillbox.option :value="$course->id">{{ $course->translatedTitle() }}</flux:pillbox.option>
                @endforeach
            </flux:pillbox>

            {{-- the map on the page of the offer follows the place --}}
            <flux:input icon="map-pin" wire:model="form.place" :label="__('messages.job_location')" placeholder="Ilmenau" />

            <div class="flex items-center lg:self-end lg:h-10">
                <flux:checkbox wire:model="form.remote" :label="__('messages.job_remote_possible')" />
            </div>


            <flux:field>
                <flux:label>{{ __('messages.job_link') }}</flux:label>
                <flux:input.group>
                    <flux:input.group.prefix>{{ App\Support\Links::PREFIXES['link'] }}</flux:input.group.prefix>
                    <flux:input wire:model.live.blur="form.link" data-link-prefix="{{ App\Support\Links::PREFIXES['link'] }}" :aria-label="__('messages.job_link')" />
                </flux:input.group>
                <flux:error name="form.link" />
            </flux:field>

            <flux:input icon="euro" wire:model="form.salary" :label="__('messages.job_salary')" />
        </div>
    </div>
</fieldset>

<fieldset>
    <legend>{{ __('messages.visibility') }}</legend>
    <div class="p-4 grid lg:grid-cols-2 gap-6">
        <flux:date-picker selectable-header wire:model="form.published_from" :min="$form->jobOffer ? null : 'today'" :placeholder="__('messages.select_date')" :label="__('messages.visibility_start') . ' *'" />
        <flux:date-picker selectable-header wire:model="form.published_until" min="today" :placeholder="__('messages.select_date')" :label="__('messages.visibility_end') . ' *'" />
    </div>
</fieldset>

<fieldset>
    <legend>{{ __('messages.contact') }}</legend>
    <div class="p-4 grid lg:grid-cols-2 gap-6">
        <flux:input icon="user" wire:model.live.blur="form.contact_person" :label="__('messages.contact_person') . ' *'" placeholder="Max Mustermann" />
        <flux:input icon="mail" type="email" wire:model="form.contact_email" :label="__('messages.contact_email') . ' *'" placeholder="info@example.org" />
        <flux:input icon="phone" type="tel" wire:model="form.contact_phone" :label="__('messages.contact_phone')" placeholder="+49 1234 567890" />
        <div class="flex items-center lg:self-end lg:h-10">
            <flux:checkbox wire:model="form.contact_public" :label="__('messages.publish_contact_data')" />
        </div>
    </div>
</fieldset>
