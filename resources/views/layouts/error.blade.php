{{--
    Layout for the error pages (P4-13, resources/views/errors). It needs no session, signed-in
    user or database, so a 500 or a 503 can still draw it; the language is the one SetLocale
    chose, or the browser's when the request never reached it (bootstrap/app.php).
    Props: code (the HTTP status), title, message; the slot holds the actions.
--}}
@props([
    'code',
    'title',
    'message',
])

@php($locale = \App\Enums\Locale::current())

<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}" class="h-full bg-stone-50">
    <head>
        @include('partials.head', ['title' => $title, 'noindex' => true])
    </head>
    <body class="flex min-h-full flex-col font-sans text-stone-900 antialiased">
        <header class="px-6 py-4">
            <a href="{{ url('/') }}" class="text-lg font-semibold">{{ __('ui.app_name') }}</a>
        </header>

        <main id="main" class="flex flex-1 justify-center px-4 pb-12 pt-6 sm:items-center">
            <div class="flex w-full max-w-md flex-col items-center gap-4 text-center" data-error-page="{{ $code }}">
                <p class="rounded-full bg-brand-50 px-3 py-1 text-sm font-semibold text-brand-700">
                    {{ __('errors.code', ['code' => $code]) }}
                </p>
                <h1 class="text-2xl font-semibold text-balance">{{ $title }}</h1>
                <p class="text-sm/6 text-stone-600 text-pretty">{{ $message }}</p>

                <div class="mt-2 flex flex-wrap justify-center gap-3">
                    {{ $slot }}
                </div>
            </div>
        </main>

        <footer class="flex flex-col items-center gap-2 px-6 pb-8 text-xs text-stone-500">
            @include('partials.legal-links', ['class' => 'flex flex-wrap justify-center gap-x-4 gap-y-1'])
            <a href="{{ route('help.index') }}" class="hover:text-stone-900 hover:underline">{{ __('help.title') }}</a>
        </footer>
    </body>
</html>
