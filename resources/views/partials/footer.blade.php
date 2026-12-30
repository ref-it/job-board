{{--
    The footer of the public pages, like the one of stura-ilmenau.de: dark, a
    top edge in the StuRa yellow, three columns, the legal links at the bottom.
    The operator comes from config/jobs.php (OPERATOR_* in .env) - it is not
    the app: without a name none is shown, without any details no column.
--}}
@php
    $operator = config('jobs.operator');
    $operatorName = filled($operator['name'] ?? null) ? $operator['name'] : null;
    $operatorHost = filled($operator['url'] ?? null) ? preg_replace('#^https?://(www\.)?#', '', rtrim($operator['url'], '/')) : null;
    $hasOperatorColumn = $operatorName !== null || filled($operator['address'] ?? null) || filled(config('jobs.contact_email')) || $operatorHost !== null;
    $linkButton = 'flex items-center gap-2 rounded-md border border-zinc-600 px-3 py-2 text-white transition hover:bg-zinc-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stura';
    $heading = 'font-heading text-xl font-bold text-stura';
@endphp
<footer class="w-full mt-16 bg-zinc-800 text-white border-t-[3px] border-stura print:hidden">
    <div class="max-w-[90rem] mx-auto grid gap-8 px-6 pt-8 pb-12 {{ $hasOperatorColumn ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} sm:px-8">
        {{-- the operator: address and contact --}}
        @if ($hasOperatorColumn)
        <div>
            @if ($operatorName !== null)
                <p class="{{ $heading }} mb-6">{{ $operatorName }}</p>
            @endif
            <div class="grid grid-cols-[1.5rem_1fr] gap-2">
                @if (filled($operator['address'] ?? null))
                    <flux:icon.map-pin variant="mini" class="mt-0.5" />
                    <div>{!! nl2br(e($operator['address'])) !!}</div>
                @endif
                {{-- the address is not in the page as such, against spam: reversed and
                     base64-encoded, put together only when clicked --}}
                @if (filled($contact = config('jobs.contact_email')))
                    <flux:icon.mail variant="mini" class="mt-0.5" />
                    <div x-data="{ contact: @js(base64_encode(strrev((string) $contact))) }">
                        <button type="button" class="cursor-pointer font-semibold border-b-2 border-dotted border-current hover:border-solid" x-on:click="window.location.href = 'mailto:' + atob(contact).split('').reverse().join('')">{{ __('messages.contact_us') }}</button>
                    </div>
                @endif
                @if (filled($operator['url'] ?? null))
                    <flux:icon.globe variant="mini" class="mt-0.5" />
                    <div><a href="{{ $operator['url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold border-b-2 border-dotted border-current hover:border-solid">{{ $operatorHost }}</a></div>
                @endif
            </div>
        </div>
        @endif

        <nav aria-label="{{ __('messages.for_companies') }}">
            <p class="{{ $heading }} mb-4">{{ __('messages.for_companies') }}</p>
            <div class="grid gap-3">
                <a wire:navigate href="{{ route('jobs.submit') }}" class="{{ $linkButton }}">{{ __('messages.submit_offer') }}<flux:icon.arrow-right variant="mini" class="ms-auto" /></a>
                @auth('web')
                    <a wire:navigate href="{{ route('jobs.mine') }}" class="{{ $linkButton }}">{{ __('messages.my_job_offers') }}<flux:icon.arrow-right variant="mini" class="ms-auto" /></a>
                @else
                    <a href="{{ route('login') }}" class="{{ $linkButton }}">{{ __('messages.login') }}<flux:icon.arrow-right variant="mini" class="ms-auto" /></a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="{{ $linkButton }}">{{ __('messages.register') }}<flux:icon.arrow-right variant="mini" class="ms-auto" /></a>
                    @endif
                @endauth
            </div>
        </nav>

        <nav aria-label="{{ __('messages.stay_informed') }}">
            <p class="{{ $heading }} mb-4">{{ __('messages.stay_informed') }}</p>
            <div class="grid gap-3">
                <a wire:navigate href="{{ route('newsletter') }}" class="{{ $linkButton }}">{{ __('messages.newsletter') }}<flux:icon.arrow-right variant="mini" class="ms-auto" /></a>
                <a href="{{ route('feed') }}" class="{{ $linkButton }}">{{ __('messages.feed') }}<flux:icon.arrow-right variant="mini" class="ms-auto" /></a>
                @if (filled($operator['url'] ?? null))
                    <a href="{{ $operator['url'] }}" target="_blank" rel="noopener noreferrer" class="{{ $linkButton }}">{{ $operatorName ?? $operatorHost }}<flux:icon.arrow-up-right variant="mini" class="ms-auto" /></a>
                @endif
            </div>
        </nav>
    </div>

    <div class="bg-zinc-900 dark:bg-zinc-950">
        <div class="max-w-[90rem] mx-auto flex flex-wrap items-center gap-x-6 gap-y-3 px-6 py-4 sm:px-8">
            <div class="me-auto">
                @if ($operatorName !== null)
                    &copy; {{ date('Y') }} {{ $operatorName }}
                    <span aria-hidden="true" class="mx-1 text-zinc-500">·</span>
                @endif
                {{-- the EUPL asks for access to the source code, also of a service --}}
                <a href="https://github.com/ref-it/job-board" target="_blank" rel="noopener noreferrer" class="text-zinc-300 hover:text-white hover:underline underline-offset-4">{{ __('messages.source_code') }} (EUPL 1.2)</a>
            </div>
            <nav aria-label="{{ __('messages.legal') }}" class="flex flex-wrap gap-3 text-sm">
                @foreach (['imprint' => 'imprint', 'privacy' => 'privacy_policy', 'accessibility' => 'accessibility'] as $route => $label)
                    <a wire:navigate href="{{ route($route) }}" class="rounded-md border border-zinc-700 bg-zinc-900 px-2.5 py-1 text-white transition hover:bg-zinc-800 dark:bg-zinc-950">{{ __('messages.'.$label) }}</a>
                @endforeach
            </nav>
        </div>
    </div>
</footer>
