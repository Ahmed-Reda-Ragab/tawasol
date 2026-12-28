{{-- Shared <head> contents. Variables: $title (optional page title), $noindex (bool), $description (optional, for public pages). --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if ($noindex ?? false)
    <meta name="robots" content="noindex, nofollow">
@endif
<title>@if (filled($title ?? null)){{ $title }} · @endif{{ __('ui.app_name') }}</title>
@if (filled($description ?? null))
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ __('ui.app_name') }}">
    <meta property="og:title" content="{{ filled($title ?? null) ? $title.' · '.__('ui.app_name') : __('ui.app_name') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
@endif
@fonts('ibm-plex-sans-arabic')
@vite(['resources/css/app.css', 'resources/js/app.js'])
