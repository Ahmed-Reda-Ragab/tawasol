{{-- Layout for signed-out pages (register, login, password reset): one centred card. --}}
@props([
    'title' => null,
])

@php($locale = \App\Enums\Locale::current())

<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}" class="h-full bg-stone-50">
    <head>
        @include('partials.head', ['title' => $title, 'noindex' => true])
    </head>
    <body class="flex min-h-full flex-col font-sans text-stone-900 antialiased">
        <header class="flex items-center justify-between gap-4 px-6 py-4">
            <a href="{{ url('/') }}" class="text-lg font-semibold">{{ __('ui.app_name') }}</a>
            @include('partials.locale-switcher')
        </header>

        <main id="main" class="flex flex-1 justify-center px-4 pb-12 pt-6 sm:items-center">
            <div class="flex w-full max-w-md flex-col gap-6">
                @if (filled($title))
                    <h1 class="text-center text-2xl font-semibold">{{ $title }}</h1>
                @endif

                @include('partials.flash')

                <div class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </body>
</html>
