@if(isset($title))
    <title>{{ $title . ' | ' . config('app.name') }}</title>
@else
    <title>{{ config('app.name') }}</title>
@endif
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="">
<meta name="theme-color" content="#27272a">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ isset($title) ? $title . ' | ' . config('app.name') : config('app.name') }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
@if(file_exists(public_path('og-image.jpg')))
    <meta property="og:image" content="{{ asset('og-image.jpg') }}">
@endif
@include('partials.favicon')
<link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} – {{ __('messages.job_offers') }}" href="{{ route('feed') }}">
@livewireStyles
@fluxAppearance
@vite('resources/css/app.css')
@vite('resources/js/app.js')
