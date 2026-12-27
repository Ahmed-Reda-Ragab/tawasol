{{--
    Layout for Tawasol's own public pages (home now; pricing and help later, P4-12):
    a sticky header with sign-in and sign-up, and a footer. Indexable.
--}}
@props([
    'title' => null,
    'description' => null,
])

@php
    $locale = \App\Enums\Locale::current();
    $nav = [
        'features' => __('welcome.nav.features'),
        'themes' => __('welcome.nav.themes'),
        'how' => __('welcome.nav.how'),
        'faq' => __('welcome.nav.faq'),
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}" class="scroll-smooth bg-white">
    <head>
        @include('partials.head', ['title' => $title, 'description' => $description])
    </head>
    <body class="font-sans text-stone-900 antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">{{ __('ui.skip_to_content') }}</a>

        <header class="sticky top-0 z-40 border-b border-stone-200/70 bg-white/80 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-bold">
                    <x-marketing.logo-mark />
                    {{ __('ui.app_name') }}
                </a>

                <nav aria-label="{{ __('welcome.nav.label') }}" class="hidden items-center gap-1 lg:flex">
                    @foreach ($nav as $anchor => $label)
                        <a href="#{{ $anchor }}" class="rounded-lg px-3 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100 hover:text-stone-900">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2 sm:gap-3">
                    <div class="hidden sm:block">@include('partials.locale-switcher')</div>
                    <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100 sm:inline-flex">{{ __('welcome.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ __('welcome.nav.start') }}</a>
                </div>
            </div>
        </header>

        <main id="main">
            {{ $slot }}
        </main>

        <footer class="border-t border-stone-200 bg-stone-50">
            <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between">
                <div class="flex flex-col gap-2">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold">
                        <x-marketing.logo-mark class="size-7 text-sm" />
                        {{ __('ui.app_name') }}
                    </a>
                    <p class="text-sm text-stone-500">{{ __('welcome.footer.tagline') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-stone-600">
                    <a href="{{ route('login') }}" class="hover:text-stone-900">{{ __('welcome.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="hover:text-stone-900">{{ __('welcome.nav.start') }}</a>
                    <div class="sm:hidden">@include('partials.locale-switcher')</div>
                </div>
            </div>
            <div class="border-t border-stone-200">
                <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-stone-500 sm:px-6">{{ __('welcome.footer.rights', ['year' => now()->year]) }}</p>
            </div>
        </footer>
    </body>
</html>
