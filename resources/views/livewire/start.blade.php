<div class="pb-4">
    {{-- the dark band across the whole width of <main>; while scrolling only its
         background lags behind (parallax in app.js), the title and the filters move
         over it. clip-path cuts the background off at the header but lets it slide
         down behind the filters. wire:ignore keeps the moved background on updates. --}}
    <section x-data="parallax" wire:ignore class="relative text-white [clip-path:inset(0_0_-25rem_0)]" style="width: 100cqw; margin-left: calc(50% - 50cqw)">
        <div x-ref="background" aria-hidden="true" class="absolute inset-x-0 -top-60 bottom-0 bg-zinc-800 dark:bg-zinc-950 will-change-transform"></div>
        <div class="relative max-w-[90rem] mx-auto px-6 pt-14 pb-32 sm:px-8">
            <span aria-hidden="true" class="block h-1 w-14 rounded-full bg-stura"></span>
            <h1 class="mt-3.5 font-heading text-4xl font-bold leading-tight sm:text-5xl">{{ __('messages.pageTitle') }}</h1>
        </div>
    </section>

    <div class="px-6 sm:px-8 space-y-12">
        {{-- the filters, applied with the button only --}}
        <flux:card class="relative z-10 -mt-22 p-0! overflow-hidden shadow">
            <div class="border-b border-zinc-900/8 bg-zinc-50 px-6 py-4 dark:border-white/10 dark:bg-white/5">
                <h2 class="font-heading text-xl font-bold text-zinc-800 dark:text-white">{{ __('messages.what_are_you_looking_for') }}</h2>
            </div>

            <form wire:submit="applyFilters" aria-label="{{ __('messages.filter') }}" class="grid items-start gap-x-6 gap-y-5 p-6 sm:grid-cols-2 lg:grid-cols-3">
                <flux:input icon="search" wire:model="search" :label="__('messages.search_label')" :placeholder="__('messages.search_placeholder')" clearable />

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

                {{-- the place with the radius, remote work right next to it --}}
                <flux:field>
                    <flux:label for="filter-place">{{ __('messages.job_location') }}</flux:label>
                    <flux:input.group>
                        <flux:input id="filter-place" icon="map-pin" class="min-w-0 [&_input]:min-w-0" wire:model="place" />
                        <flux:select variant="listbox" wire:model="radius" class="max-w-fit shrink-0" :aria-label="__('messages.radius')">
                            <flux:select.option value="0">{{ __('messages.radius_km', ['km' => 0]) }}</flux:select.option>
                            @foreach ($radii as $km)
                                <flux:select.option :value="$km">{{ __('messages.radius_km', ['km' => $km]) }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </flux:input.group>
                    @if ($placeNotFound)
                        <flux:description>{{ __('messages.place_not_found') }}</flux:description>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                        <flux:checkbox wire:model="remote" :label="__('messages.job_remote_possible')" />
                        {{-- required by the licence of GeoNames (CC BY), shown with the field
                             right away: the radius only applies after "Suchen" --}}
                        @if ($placesAvailable)
                            <flux:text class="ms-auto text-xs">
                                {{ __('messages.place_data') }}
                                <flux:link href="https://www.geonames.org/" target="_blank" rel="noopener noreferrer" class="text-xs!">GeoNames</flux:link>
                                (<flux:link href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener noreferrer license" class="text-xs!">CC-BY 4.0</flux:link>)
                            </flux:text>
                        @endif
                    </div>
                </flux:field>

                <flux:pillbox multiple searchable clearable wire:model="languages" :label="__('messages.job_languages')" :placeholder="__('messages.any')">
                    @foreach ($languageOptions as $locale => $language)
                        <flux:pillbox.option :value="$locale">
                            <span class="inline-flex items-center gap-2" lang="{{ $locale }}"><flux:flag :country="$language['flag']" size="xs" />{{ $language['name'] }}</span>
                        </flux:pillbox.option>
                    @endforeach
                </flux:pillbox>

                {{-- at the bottom of the card, level with the end of the row --}}
                <div class="flex flex-wrap items-center justify-end gap-2 self-end">
                    @if ($filtered)
                        <flux:button icon="x" wire:click="resetFilters">{{ __('messages.reset') }}</flux:button>
                    @endif
                    <flux:button type="submit" variant="primary" icon="search" class="min-w-36">{{ __('messages.search') }}</flux:button>
                </div>
            </form>
        </flux:card>

        @if (session('status'))
            <flux:callout icon="check" color="green" :heading="session('status')" />
        @endif

        {{-- the same columns as the footer: the side column as wide as its right one --}}
        <div class="grid items-start gap-8 lg:grid-cols-3">
            <section id="job-offers" class="min-w-0 space-y-4 scroll-mt-6 lg:col-span-2" aria-labelledby="job-offers-heading">
                <div class="flex flex-wrap items-end gap-x-4 gap-y-3">
                    <div class="me-auto">
                        <h2 id="job-offers-heading" class="font-heading text-2xl font-bold text-zinc-800 dark:text-white">{{ __('messages.current_offers') }}</h2>
                        <flux:badge size="sm" class="mt-2">{{ trans_choice('messages.offers_count', $jobOffers->total(), ['count' => $jobOffers->total()]) }}</flux:badge>
                    </div>
                    {{-- the sort applies right away, it is no filter --}}
                    @if ($jobOffers->isNotEmpty())
                        <flux:field variant="inline" class="items-center gap-3!">
                            <flux:label class="mb-0!">{{ __('messages.sort_by') }}</flux:label>
                            <flux:select variant="listbox" size="sm" class="w-56!" wire:model.live="sort">
                                @foreach ($sortOptions as $option)
                                    <flux:select.option :value="$option">{{ __('messages.sort_'.$option) }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </flux:field>
                    @endif
                </div>

                {{-- reached through the name of a company on one of its offers --}}
                @if ($selectedOrganizations->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($selectedOrganizations as $organization)
                            <flux:badge size="lg" color="zinc" icon="building-2">
                                {{ __('messages.job_offers_of', ['name' => $organization->name]) }}
                                <flux:badge.close wire:click="removeOrganization('{{ $organization->id }}')" :aria-label="__('messages.remove_filter')" />
                            </flux:badge>
                        @endforeach
                    </div>
                @endif

                @forelse ($jobOffers as $jobOffer)
                    <a
                        wire:key="job-offer-{{ $jobOffer->id }}"
                        wire:navigate
                        href="{{ route('jobs.show', $jobOffer) }}"
                        class="flex flex-col sm:flex-row gap-2 rounded-lg border bg-white dark:bg-zinc-800 shadow-xs hover:bg-zinc-50 dark:hover:bg-zinc-700 ring-offset-2 ring-offset-zinc-50 dark:ring-offset-zinc-900 hover:ring-2 hover:ring-(--color-accent) focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--color-accent) p-4 text-zinc-800 dark:text-white transition {{ $jobOffer->featured ? 'border-(--color-accent)' : 'border-zinc-900/10 dark:border-zinc-700' }}"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            @include('livewire.jobs.partials.logo', ['organization' => $jobOffer->organization, 'size' => 'size-12', 'alt' => ''])
                            <div class="flex flex-col min-w-0">
                                <span class="font-semibold text-lg">
                                    <span lang="{{ $jobOffer->language }}">{{ $jobOffer->title }}</span>
                                    {{-- only worth telling when it differs from the language of the page --}}
                                    @if ($jobOffer->language !== app()->getLocale())
                                        <flux:flag :country="$jobOffer->languageDetails()['flag']" size="xs" class="inline-block align-middle ms-1" :alt="__('messages.offer_in_language', ['language' => $jobOffer->languageDetails()['name']])" />
                                    @endif
                                </span>
                                <span class="text-zinc-500 dark:text-zinc-400">{{ $jobOffer->organization?->name }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col gap-1 items-start sm:items-end sm:ml-auto shrink-0">
                            @if ($jobOffer->categoryModels()->isNotEmpty())
                                <div class="flex flex-wrap gap-1 sm:justify-end">
                                    @foreach ($jobOffer->categoryModels() as $category)
                                        <flux:badge color="sky" size="sm">{{ $category->translatedTitle() }}</flux:badge>
                                    @endforeach
                                </div>
                            @endif
                            @if ($jobOffer->place || $jobOffer->remote)
                                <span class="flex items-center gap-1.5 text-zinc-500 dark:text-zinc-400">
                                    <flux:icon.map-pin variant="micro" />
                                    {{ collect([$jobOffer->place, $jobOffer->distance() !== null ? __('messages.distance_km', ['km' => $jobOffer->distance()]) : null, $jobOffer->remote ? __('messages.job_remote') : null])->filter()->implode(' · ') }}
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    @if ($othersExist)
                        {{-- there are offers, just none matching the filters - the language of the page included --}}
                        <flux:callout icon="info" color="yellow" inline :heading="__('messages.no_matching_job_offers')">
                            <flux:callout.text>{{ __('messages.adjust_filters') }}</flux:callout.text>
                            @if ($filtered)
                                <x-slot name="actions">
                                    <flux:button icon="x" wire:click="resetFilters">{{ __('messages.reset_filters') }}</flux:button>
                                </x-slot>
                            @endif
                        </flux:callout>
                    @else
                        <flux:callout icon="info" color="yellow" :heading="__('messages.no_job_offers')" />
                    @endif
                @endforelse

                @if ($jobOffers->hasPages())
                    <flux:pagination :paginator="$jobOffers" scroll-to="#job-offers" />
                @endif
            </section>

            <aside class="min-w-0 space-y-6" aria-label="{{ __('messages.more_options') }}">
                {{-- for the companies: addressed formally --}}
                <div class="space-y-3 rounded-xl border border-black/10 bg-(--color-accent) p-6 text-(--color-accent-foreground) shadow-xs">
                    <h2 class="font-heading text-xl font-bold">{{ __('messages.seeking_support') }}</h2>
                    <p class="opacity-90">{{ __('messages.seeking_support_text') }}</p>
                    <flux:button icon="file-plus" wire:navigate href="{{ route('jobs.submit') }}">{{ __('messages.submit_offer') }}</flux:button>
                </div>

                {{-- the newsletter (topics and frequency are chosen on its page) and the feed, alike --}}
                <flux:card class="space-y-3">
                    <h2 class="font-heading text-xl font-bold text-(--color-accent-content)">{{ __('messages.stay_informed') }}</h2>

                    <a wire:navigate href="{{ route('newsletter') }}" class="flex items-center gap-3 rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-zinc-800 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-white/5 dark:text-white dark:hover:bg-white/10">
                        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">
                            <flux:icon.mail variant="mini" />
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block text-sm font-semibold">{{ __('messages.email_newsletter') }}</span>
                            <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('messages.newsletter_hint') }}</span>
                        </span>
                        <flux:icon.chevron-right variant="micro" class="ms-auto text-zinc-400" />
                    </a>

                    {{-- the feed of the offers as filtered above --}}
                    <a href="{{ $feedUrl }}" class="flex items-center gap-3 rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-zinc-800 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-white/5 dark:text-white dark:hover:bg-white/10">
                        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">
                            <flux:icon.rss variant="mini" />
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block text-sm font-semibold">{{ __('messages.feed') }}</span>
                            <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('messages.feed_hint') }}</span>
                        </span>
                        <flux:icon.chevron-right variant="micro" class="ms-auto text-zinc-400" />
                    </a>
                </flux:card>

                {{-- texts from the administration (Startseite): the general notes and,
                     below them, further offers - each left out without a text --}}
                @foreach ([['notes', $notes, 'info'], ['further_offers', $moreOffers, 'briefcase-business']] as [$label, $html, $icon])
                    @if (filled(trim(strip_tags($html))))
                        <flux:card wire:key="info-{{ $label }}" class="space-y-3">
                            <h2 class="flex items-center gap-2 font-heading text-xl font-bold text-(--color-accent-content)">
                                <flux:icon :name="$icon" variant="mini" />
                                {{ __('messages.'.$label) }}
                            </h2>
                            {{-- a limited height, the rest can be expanded --}}
                            <div x-data="{ expanded: false, overflowing: false }" x-init="$nextTick(() => overflowing = $refs.content.scrollHeight > $refs.content.clientHeight + 1)">
                                <div
                                    x-ref="content"
                                    id="info-{{ $label }}"
                                    class="text relative overflow-hidden text-zinc-800 dark:text-white [&>:last-child]:mb-0"
                                    :class="expanded ? '' : 'max-h-[14rem]'"
                                    :style="!expanded && overflowing ? 'mask-image: linear-gradient(to bottom, black 60%, transparent)' : ''"
                                >
                                    {!! $html !!}
                                </div>
                                <div x-show="overflowing" x-cloak class="mt-2">
                                    <flux:button size="sm" variant="ghost" icon="chevron-down" x-show="!expanded" @click="expanded = true" aria-controls="info-{{ $label }}" aria-expanded="false">{{ __('messages.show_more') }}</flux:button>
                                    <flux:button size="sm" variant="ghost" icon="chevron-up" x-show="expanded" x-cloak @click="expanded = false" aria-controls="info-{{ $label }}" aria-expanded="true">{{ __('messages.show_less') }}</flux:button>
                                </div>
                            </div>
                        </flux:card>
                    @endif
                @endforeach
            </aside>
        </div>
    </div>
</div>
