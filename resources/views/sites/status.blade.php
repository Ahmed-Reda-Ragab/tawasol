{{--
    What a public website address shows when there is no website to show (P1-10):
    $state is not_found (no such address or page), not_published, or unavailable
    (suspended by Tawasol staff: a neutral page, plan §13). $locale is the website's
    language when it is known, else the visitor's. Stateless: no session, no CSRF token.
--}}
@php
    $language = $locale->value;
@endphp
<!DOCTYPE html>
<html lang="{{ $language }}" dir="{{ $locale->direction() }}" class="h-full bg-stone-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ __('site.status.'.$state.'.title', [], $language) }}</title>
        @fonts('ibm-plex-sans-arabic')
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-full flex-col items-center justify-center gap-12 px-6 py-16 font-sans text-stone-900 antialiased">
        <main class="flex max-w-md flex-col items-center gap-5 text-center">
            <x-marketing.logo-mark class="size-12" />
            <h1 class="text-2xl font-semibold text-balance">{{ __('site.status.'.$state.'.title', [], $language) }}</h1>
            <p class="leading-relaxed text-stone-600">{{ __('site.status.'.$state.'.message', [], $language) }}</p>
        </main>

        <footer class="text-sm text-stone-500">
            <a href="{{ config('app.url') }}" class="font-medium text-brand-700 hover:underline">{{ __('site.status.made_with', [], $language) }}</a>
        </footer>
    </body>
</html>
