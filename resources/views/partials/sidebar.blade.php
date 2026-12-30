<flux:sidebar collapsible="mobile" role="navigation" :aria-label="__('messages.main_navigation')" class="w-[18rem]! shrink-0 p-0! flex flex-col gap-0! h-full grow bg-zinc-100 dark:bg-zinc-800">
    <flux:sidebar.header class="flex h-[4rem] pr-3 shrink-0 items-center bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 border-r lg:border-r-0 border-r-zinc-300 dark:border-r-zinc-700 z-10">
        <a wire:navigate href="{{ request()->is('admin*') ? route('admin') : route('start') }}" class="h-full flex flex-1 items-center justify-start lg:justify-center px-6">
            @include('partials.brand')
        </a>
        <flux:sidebar.collapse class="lg:hidden" />
    </flux:sidebar.header>

    <flux:sidebar.nav role="none" class="grow overflow-y-auto border-r border-zinc-200 dark:border-zinc-700 px-6 py-4">
        @if (request()->is('admin*'))
            <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mb-2">{{ __('messages.administration') }}</div>
            <livewire:admin.pending-job-offers-item />
            <flux:sidebar.item icon="building-2" wire:navigate href="{{ route('admin.organizations') }}" :current="request()->is('admin/organizations*')">
                {{ __('messages.organizations') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="tags" wire:navigate href="{{ route('admin.categories') }}" :current="request()->is('admin/categories*')">
                {{ __('messages.categories') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="graduation-cap" wire:navigate href="{{ route('admin.courses') }}" :current="request()->is('admin/courses*')">
                {{ __('messages.courses') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="mail" wire:navigate href="{{ route('admin.newsletter') }}" :current="request()->is('admin/newsletter*')">
                {{ __('messages.newsletter_subscribers') }}
            </flux:sidebar.item>

            <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mt-6 mb-2">{{ __('messages.content') }}</div>
            <flux:sidebar.item icon="file-pen" wire:navigate href="{{ route('admin.info.start') }}" :current="request()->is('admin/info/start')">
                {{ __('messages.start_info') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="scale" wire:navigate href="{{ route('admin.info.legal') }}" :current="request()->is('admin/info/legal')">
                {{ __('messages.legal_info') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="house" wire:navigate href="{{ route('start') }}" class="mt-6">
                {{ __('messages.to_job_portal') }}
            </flux:sidebar.item>
        @else
            <flux:sidebar.item icon="briefcase-business" wire:navigate href="{{ route('start') }}" :current="request()->is('/') || request()->is('jobs/*') && ! request()->is('jobs/submit', 'jobs/mine', 'jobs/*/edit')">
                {{ __('messages.job_offers') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="file-plus" wire:navigate href="{{ route('jobs.submit') }}" :current="request()->is('jobs/submit')">
                {{ __('messages.submit_job') }}
            </flux:sidebar.item>
            @auth('web')
                <flux:sidebar.item icon="files" wire:navigate href="{{ route('jobs.mine') }}" :current="request()->is('jobs/mine') || request()->is('jobs/*/edit')">
                    {{ __('messages.my_job_offers') }}
                </flux:sidebar.item>
            @endauth
            <flux:sidebar.item icon="mail" wire:navigate href="{{ route('newsletter') }}" :current="request()->is('newsletter')">
                {{ __('messages.newsletter') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="rss" href="{{ route('feed') }}">
                {{ __('messages.feed') }}
            </flux:sidebar.item>

            @auth('admin')
                <flux:sidebar.item icon="shield-check" wire:navigate href="{{ route('admin.jobs') }}" class="mt-6">
                    {{ __('messages.administration') }}
                </flux:sidebar.item>
            @endauth
        @endif
    </flux:sidebar.nav>

    {{-- the address is not in the page as such, against spam: reversed and
         base64-encoded, put together only when clicked --}}
    @if (filled($contact = config('jobs.contact_email')))
        <div class="shrink-0 border-t border-r border-zinc-200 dark:border-zinc-700 px-6 py-4" x-data="{ contact: @js(base64_encode(strrev((string) $contact))) }">
            <flux:button icon="at-sign" class="w-full" x-on:click="window.location.href = 'mailto:' + atob(contact).split('').reverse().join('')">
                {{ __('messages.contact_us') }}
            </flux:button>
        </div>
    @endif
</flux:sidebar>
