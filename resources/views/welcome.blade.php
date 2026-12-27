@php($locale = \App\Enums\Locale::current())
<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('welcome.title') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="grid min-h-screen place-items-center bg-stone-50 px-6 text-stone-900 antialiased">
        <main class="space-y-3 text-center">
            <h1 class="text-4xl font-semibold">{{ __('welcome.title') }}</h1>
            <p class="text-lg text-stone-600">{{ __('welcome.tagline') }}</p>
            <p class="text-sm text-stone-500">{{ __('welcome.coming_soon') }}</p>
        </main>
    </body>
</html>
