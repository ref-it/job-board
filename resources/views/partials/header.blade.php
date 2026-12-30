{{-- $public: outside the administration, the logo instead of the sidebar and the
     trail (there is none there), the contents
     lined up with the page container (max-w-[90rem] with px-6 / sm:px-8) --}}
<flux:navbar :aria-label="__('messages.user_menu')" class="flex h-[4rem] min-w-0 shrink-0 items-center gap-x-4 border-b border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 z-10 print:hidden {{ ($public ?? false) ? 'px-[max(1.5rem,calc((100%-90rem)/2+1.5rem))] sm:gap-x-6 sm:px-[max(2rem,calc((100%-90rem)/2+2rem))]' : 'px-4 sm:gap-x-6 sm:px-6 lg:px-8' }}">
    @if ($public ?? false)
        <div class="min-w-0 flex-1 h-full">
            <a wire:navigate href="{{ route('start') }}" class="inline-flex h-full items-center" title="{{ __('messages.start') }}">
                @include('partials.brand')
            </a>
        </div>
    @else
        <flux:sidebar.toggle class="lg:hidden" icon="menu" />

        {{-- error pages show their error instead of the trail of the route --}}
        <div class="min-w-0 flex-1">
            @include('partials.trail')
        </div>
    @endif

    <div class="flex items-center gap-x-2 ml-auto">
        {{-- the language of the interface, with flags like ELSA --}}
        <flux:dropdown>
            @php $current = config('app.locales')[app()->getLocale()] ?? null; @endphp
            <flux:button variant="ghost" icon:trailing="chevron-down" :title="__('messages.select_site_language')">
                @if ($current)
                    <flux:flag :country="$current['flag']" size="sm" />
                    <span class="sr-only">{{ __('messages.language') }}: {{ $current['name'] }}</span>
                @endif
            </flux:button>

            <flux:menu>
                <flux:menu.radio.group>
                    @foreach (config('app.locales') as $locale => $language)
                        <flux:menu.radio wire:navigate href="{{ route('language', ['language' => $locale]) }}" :checked="app()->getLocale() === $locale" lang="{{ $locale }}">
                            <flux:flag :country="$language['flag']" size="sm" class="me-2" />
                            {{ $language['name'] }}
                        </flux:menu.radio>
                    @endforeach
                </flux:menu.radio.group>
            </flux:menu>
        </flux:dropdown>

        <flux:dropdown>
            @php
                $admin = auth('admin')->user();
                $organization = auth('web')->user();
            @endphp
            <flux:profile :chevron="false" avatar:name="{{ $admin?->name ?? $organization?->name ?? '?' }}" />

            <flux:navmenu class="w-64">
                @if ($admin)
                    <div class="px-2 py-1.5" role="none">
                        <p class="truncate text-zinc-800 dark:text-white font-semibold" role="none">{{ $admin->name }}</p>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400" role="none">{{ __('messages.administrator') }}</p>
                    </div>
                    {{-- no link to the administration: it is reached at /admin --}}
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <flux:navmenu.item type="submit" icon="log-out">{{ __('messages.logout') }}</flux:navmenu.item>
                    </form>
                @endif

                @if ($admin && $organization)
                    <flux:navmenu.separator />
                @endif

                @if ($organization)
                    <div class="px-2 py-1.5" role="none">
                        <p class="truncate text-zinc-800 dark:text-white font-semibold" role="none">{{ $organization->name }}</p>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400" role="none">{{ __('messages.organization') }}</p>
                    </div>
                    <flux:navmenu.item icon="files" wire:navigate href="{{ route('jobs.mine') }}">{{ __('messages.my_job_offers') }}</flux:navmenu.item>
                    <flux:navmenu.item icon="user-pen" href="{{ route('profile.edit') }}">{{ __('messages.profile') }}</flux:navmenu.item>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <flux:navmenu.item type="submit" icon="log-out">{{ __('messages.logout') }}</flux:navmenu.item>
                    </form>
                @elseif (! $admin)
                    <flux:navmenu.item icon="log-in" href="{{ route('login') }}">{{ __('messages.login') }}</flux:navmenu.item>
                    <flux:navmenu.item icon="user-plus" href="{{ route('register') }}">{{ __('messages.register') }}</flux:navmenu.item>
                @endif

                {{-- the public pages have the legal pages in the footer --}}
                @unless ($public ?? false)
                    <flux:navmenu.separator />

                    <flux:modal.trigger name="info">
                        <flux:navmenu.item icon="info">{{ __('messages.about') }} &hellip;</flux:navmenu.item>
                    </flux:modal.trigger>

                    <flux:navmenu.separator />

                    <flux:navmenu.item wire:navigate href="{{ route('imprint') }}">{{ __('messages.imprint') }}</flux:navmenu.item>
                    <flux:navmenu.item wire:navigate href="{{ route('privacy') }}">{{ __('messages.privacy_policy') }}</flux:navmenu.item>
                    <flux:navmenu.item wire:navigate href="{{ route('accessibility') }}">{{ __('messages.accessibility') }}</flux:navmenu.item>
                @endunless
            </flux:navmenu>
        </flux:dropdown>
    </div>
</flux:navbar>
