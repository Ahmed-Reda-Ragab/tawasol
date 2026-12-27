{{-- Temporary home page until the marketing site exists. --}}
@php($locale = \App\Enums\Locale::current())

<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}" class="h-full bg-stone-50">
    <head>
        @include('partials.head', ['title' => null])
    </head>
    <body class="flex min-h-full flex-col font-sans text-stone-900 antialiased">
        <header class="flex justify-end px-6 py-4">
            @include('partials.locale-switcher')
        </header>

        <main class="flex flex-1 flex-col items-center justify-center gap-3 px-6 pb-16 text-center">
            <h1 class="text-4xl font-semibold">{{ __('welcome.title') }}</h1>
            <p class="text-lg text-stone-600">{{ __('welcome.tagline') }}</p>
            <p class="text-sm text-brand-700">{{ __('welcome.coming_soon') }}</p>
        </main>
    </body>
</html>
