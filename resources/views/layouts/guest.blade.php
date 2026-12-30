{{-- The account pages (login, registration, …) in the look of the public pages, see layouts.app --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
    <head>
        @include('partials.head')
    </head>
    <body class="flex w-full h-full public-layout">
        <a href="#content" class="skip-link">{{ __('messages.skip_to_content') }}</a>
        <div class="grid grid-rows-[auto_1fr] w-full h-full min-w-0">
            @include('partials.header', ['public' => true])
            <main id="content" tabindex="-1" class="h-full flex-1 min-w-0 overflow-x-hidden overflow-y-auto focus:outline-none flex flex-col">
                <div class="w-full flex-1 p-6 sm:px-8 sm:py-12">
                    @include('partials.account-blocked', ['class' => 'max-w-md mx-auto mb-6'])
                    <div class="max-w-md mx-auto rounded-xl border border-zinc-900/10 dark:border-white/10 bg-white dark:bg-zinc-800 shadow-xs p-6 space-y-6 text-zinc-800 dark:text-white">
                        {{ $slot }}
                    </div>
                </div>
                @include('partials.footer')
            </main>
        </div>

        @include('partials.info')

        @livewireScripts
        @fluxScripts
    </body>
</html>
