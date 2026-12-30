{{-- The administration keeps the sidebar; everywhere else the pages have the
     look of stura-ilmenau.de: the header with the logo, the footer below --}}
@php $public = ! request()->is('admin*'); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
    <head>
        @include('partials.head')
    </head>
    <body @class(['flex w-full h-full', 'public-layout' => $public])>
        <a href="#content" class="skip-link">{{ __('messages.skip_to_content') }}</a>
        @unless ($public)
            @include('partials.sidebar')
        @endunless
        <div class="grid grid-rows-[auto_1fr] w-full h-full min-w-0">
            @include('partials.header', ['public' => $public])
            <main id="content" tabindex="-1" @class(['h-full flex-1 min-w-0 overflow-x-hidden overflow-y-auto focus:outline-none', 'flex flex-col' => $public])>
                @include('partials.account-blocked', ['class' => 'px-6 pt-6 sm:px-8'])
                @if ($public)
                    {{-- no trail outside the administration --}}
                    <div class="w-full flex-1">
                        {{ $slot }}
                    </div>
                    @include('partials.footer')
                @else
                    {{ $slot }}
                @endif
            </main>
        </div>

        @persist('toast')
            <flux:toast.group position="top end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @unless ($public)
            @include('partials.info')
        @endunless

        @livewireScripts
        @fluxScripts
    </body>
</html>
