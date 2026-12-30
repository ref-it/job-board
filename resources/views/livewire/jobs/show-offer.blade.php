<div class="p-6 sm:px-8 space-y-8">
    {{-- stays at the top while scrolling, fading out the content below --}}
    <div class="sticky-bar flex items-center justify-between gap-4">
        <flux:button size="sm" variant="ghost" icon="arrow-left" wire:navigate href="{{ route('start') }}">{{ __('messages.back_to_overview') }}</flux:button>
        {{-- the organisation that submitted the offer --}}
        @if (auth('web')->user()?->can('view', $jobOffer))
            <flux:button size="sm" icon="pencil" wire:navigate href="{{ route('jobs.edit', $jobOffer) }}">{{ __('messages.edit') }}</flux:button>
        @endif
    </div>

    @if ($jobOffer->organization?->isBlocked())
        <flux:callout icon="ban" color="red" :heading="__('messages.preview_organization_blocked')" />
    @elseif (! $jobOffer->isPublished())
        <flux:callout icon="info" color="amber" :heading="__('messages.preview_not_published', ['status' => __('messages.status_' . $jobOffer->status())])" />
    @endif

    <div class="grid lg:grid-cols-[1fr_20rem] gap-8 items-start">
        <article class="space-y-8 text-zinc-800 dark:text-white min-w-0">
            <div>
                <div class="space-y-2 min-w-0">
                    <flux:heading size="xl" level="1" lang="{{ $jobOffer->language }}">{{ $jobOffer->title }}</flux:heading>
                    @if ($jobOffer->organization)
                        {{-- leads to the overview, filtered by the company --}}
                        <flux:text>
                            <flux:link variant="subtle" wire:navigate href="{{ route('start', ['organizations' => [(string) $jobOffer->organization->id]]) }}" :title="__('messages.show_all_of', ['name' => $jobOffer->organization->name])">{{ $jobOffer->organization->name }}</flux:link>
                        </flux:text>
                    @endif
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        {{-- each badge leads to the overview, filtered by it --}}
                        @foreach ($jobOffer->categoryModels() as $category)
                            <a wire:navigate href="{{ route('start', ['categories' => [(string) $category->id]]) }}" title="{{ __('messages.show_all_in', ['name' => $category->translatedTitle()]) }}" class="rounded-md hover:brightness-90 dark:hover:brightness-125 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--color-accent)">
                                <flux:badge color="sky" size="sm">{{ $category->translatedTitle() }}</flux:badge>
                            </a>
                        @endforeach
                        @foreach ($jobOffer->courseModels() as $course)
                            <a wire:navigate href="{{ route('start', ['courses' => [(string) $course->id]]) }}" title="{{ __('messages.show_all_for', ['name' => $course->translatedTitle()]) }}" class="rounded-md hover:brightness-90 dark:hover:brightness-125 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--color-accent)">
                                <flux:badge size="sm">{{ $course->translatedTitle() }}</flux:badge>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="text" lang="{{ $jobOffer->language }}">{!! App\Support\RichText::clean($jobOffer->description) !!}</div>

            {{-- set apart from the job description, whose own headings come from the editor --}}
            <section class="rounded-lg border border-zinc-200 dark:border-zinc-700 overflow-hidden" aria-labelledby="company-heading">
                {{-- the logo right-aligned in the header, left out without one --}}
                <div class="flex items-center justify-between gap-4 px-4 py-3 bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                    <h2 id="company-heading" class="min-w-0 text-base font-bold">{{ $jobOffer->organization?->name }}</h2>
                    @if ($jobOffer->organization?->logoUrl())
                        @include('livewire.jobs.partials.logo', ['organization' => $jobOffer->organization, 'size' => 'size-14', 'alt' => __('messages.logo_of', ['name' => $jobOffer->organization->name])])
                    @endif
                </div>
                <div class="text p-4 [&>:last-child]:mb-0" lang="{{ $jobOffer->language }}">{!! App\Support\RichText::clean($jobOffer->organization?->description) !!}</div>
            </section>
        </article>

        <aside class="space-y-6">
            @if ($jobOffer->place || $jobOffer->remote || $jobOffer->coordinates())
                <fieldset>
                    <legend>{{ __('messages.job_location') }}</legend>
                    <div class="p-4 empty:hidden">
                        @if ($jobOffer->place || $jobOffer->remote)
                            <ul class="space-y-2">
                                @if ($jobOffer->place)
                                    <li class="flex items-start gap-2"><flux:icon.map-pin variant="mini" class="mt-0.5 shrink-0 text-zinc-400 dark:text-zinc-500" />{{ $jobOffer->place }}</li>
                                @endif
                                @if ($jobOffer->remote)
                                    <li class="flex items-start gap-2"><flux:icon.house variant="mini" class="mt-0.5 shrink-0 text-zinc-400 dark:text-zinc-500" />{{ __('messages.job_remote_possible') }}</li>
                                @endif
                            </ul>
                        @endif
                    </div>
                    {{-- edge to edge at the bottom of the box --}}
                    @if ($jobOffer->coordinates() && config('jobs.map.style'))
                        @include('partials.map', ['marker' => $jobOffer->coordinates(), 'label' => __('messages.map_of', ['place' => $jobOffer->place ?: $jobOffer->title])])
                    @endif
                </fieldset>
            @endif

            @if ($jobOffer->salary)
                <fieldset>
                    <legend>{{ __('messages.job_salary') }}</legend>
                    <div class="p-4 flex items-start gap-2"><flux:icon.euro variant="mini" class="mt-0.5 shrink-0 text-zinc-400 dark:text-zinc-500" />{{ $jobOffer->salary }}</div>
                </fieldset>
            @endif

            @if ($jobOffer->contact_public)
                <fieldset>
                    <legend>{{ __('messages.contact') }}</legend>
                    <ul class="p-4 space-y-2">
                        <li class="flex items-start gap-2">
                            <flux:icon.user variant="mini" class="mt-0.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                            <span><span class="sr-only">{{ __('messages.contact_person') }}: </span>{{ $jobOffer->contact_person }}</span>
                        </li>
                        <li class="flex items-start gap-2 min-w-0">
                            <flux:icon.mail variant="mini" class="mt-0.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                            <flux:link class="break-all" href="mailto:{{ $jobOffer->contact_email }}"><span class="sr-only">{{ __('messages.contact_email') }}: </span>{{ $jobOffer->contact_email }}</flux:link>
                        </li>
                        @if ($jobOffer->contact_phone)
                            <li class="flex items-start gap-2">
                                <flux:icon.phone variant="mini" class="mt-0.5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                                <flux:link href="tel:{{ preg_replace('/[^+0-9]/', '', $jobOffer->contact_phone) }}"><span class="sr-only">{{ __('messages.contact_phone') }}: </span>{{ $jobOffer->contact_phone }}</flux:link>
                            </li>
                        @endif
                    </ul>
                </fieldset>
            @endif

            @php
                $links = collect([
                    ['globe', 'company_website', App\Support\Links::url('website', $jobOffer->organization?->website)],
                    ['link', 'company_linkedin', App\Support\Links::url('linkedin', $jobOffer->organization?->linkedin)],
                    ['brand-xing', 'company_xing', App\Support\Links::url('xing', $jobOffer->organization?->xing)],
                    ['brand-instagram', 'company_instagram', App\Support\Links::url('instagram', $jobOffer->organization?->instagram)],
                    ['brand-mastodon', 'company_mastodon', App\Support\Links::url('mastodon', $jobOffer->organization?->mastodon)],
                ])->filter(fn (array $link): bool => $link[2] !== null);
            @endphp
            @if ($links->isNotEmpty())
                <fieldset>
                    <legend>{{ __('messages.links') }}</legend>
                    <div class="p-4 flex flex-wrap gap-2">
                        @foreach ($links as [$icon, $field, $url])
                            <flux:button size="sm" :icon="$icon" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ __('messages.'.$field) }}</flux:button>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            @if ($link = App\Support\Links::url('link', $jobOffer->link))
                <flux:button variant="primary" icon="external-link" class="w-full" href="{{ $link }}" target="_blank" rel="noopener noreferrer">
                    {{ __('messages.to_job_offer') }}
                </flux:button>
            @endif
        </aside>
    </div>
</div>
