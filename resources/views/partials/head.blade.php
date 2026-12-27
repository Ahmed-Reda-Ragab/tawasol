{{-- Shared <head> contents. Variables: $title (optional page title), $noindex (bool). --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if ($noindex ?? false)
    <meta name="robots" content="noindex, nofollow">
@endif
<title>@if (filled($title ?? null)){{ $title }} · @endif{{ __('ui.app_name') }}</title>
@fonts('ibm-plex-sans-arabic')
@vite(['resources/css/app.css', 'resources/js/app.js'])
