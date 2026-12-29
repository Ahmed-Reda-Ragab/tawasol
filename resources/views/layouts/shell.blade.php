{{--
    Shared shell of the dashboard (layouts/app) and the admin area (layouts/admin):
    a sidebar that is static from lg up and an off-canvas drawer below it, a top bar,
    then breadcrumbs, flash messages, the page heading with optional actions, and the page.
    The dashboard's top bar has the feedback button; its dialog is printed after the page (P2-16).
    wide drops the usual content width limit, for pages laid out in panels.
    help: the help article of the page, for the dashboard's Help link; the dashboard ends with the legal links (P4-11).
    Pages use <x-layouts::app> or <x-layouts::admin>, not this component directly.
--}}
@props([
    'title' => null,
    'breadcrumbs' => [],
    'sidebar',
    'variant' => 'app',
    'wide' => false,
    'help' => null,
])

@php
    $locale = \App\Enums\Locale::current();
    $isAdmin = $variant === 'admin';
@endphp

<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}" class="h-full bg-stone-50">
    <head>
        @include('partials.head', ['title' => $title, 'noindex' => true])
    </head>
    <body class="h-full font-sans text-stone-900 antialiased">
        <a
            href="#main"
            class="sr-only rounded-md bg-white px-4 py-2 text-sm font-medium shadow focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50"
        >{{ __('ui.skip_to_content') }}</a>

        <div x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false" class="min-h-full">
            <div
                x-cloak
                x-show="sidebarOpen"
                x-transition.opacity
                x-on:click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-stone-900/40 lg:hidden"
            ></div>

            <aside
                id="sidebar"
                x-bind:class="{ 'max-lg:translate-x-0!': sidebarOpen }"
                @class([
                    'fixed inset-y-0 start-0 z-40 flex w-64 flex-col transition-transform duration-200 ease-out',
                    'max-lg:ltr:-translate-x-full max-lg:rtl:translate-x-full',
                    'border-e border-stone-200 bg-white' => ! $isAdmin,
                    'bg-stone-900 text-stone-100' => $isAdmin,
                ])
            >
                <div class="flex h-16 shrink-0 items-center justify-between gap-2 px-5">
                    <a href="{{ url('/') }}" class="flex items-center gap-2 text-lg font-semibold">
                        {{ __('ui.app_name') }}
                        @if ($isAdmin)
                            <span class="rounded-md bg-amber-400/15 px-1.5 py-0.5 text-xs font-medium text-amber-300">{{ __('ui.admin_area') }}</span>
                        @endif
                    </a>

                    <button
                        type="button"
                        x-on:click="sidebarOpen = false"
                        @class([
                            'rounded-md p-1.5 focus-visible:outline-2 focus-visible:outline-brand-600 lg:hidden',
                            'text-stone-500 hover:bg-stone-100' => ! $isAdmin,
                            'text-stone-400 hover:bg-white/10' => $isAdmin,
                        ])
                    >
                        <span class="sr-only">{{ __('ui.close_menu') }}</span>
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                @include($sidebar)
            </aside>

            <div class="flex min-h-full flex-col lg:ps-64">
                @include('partials.topbar', ['feedback' => ! $isAdmin, 'help' => $isAdmin ? false : $help])

                <main id="main" @class(['mx-auto flex w-full flex-1 flex-col gap-6 px-4 py-6 sm:px-6 lg:px-8', 'max-w-6xl' => ! $wide, 'max-w-[120rem]' => $wide])>
                    @include('partials.breadcrumbs', ['items' => $breadcrumbs])
                    @include('partials.flash')
                    @unless ($isAdmin)
                        @include('partials.app.verify-banner')
                        @include('partials.app.suspension-banner')
                        @include('partials.app.deletion-banner')
                        @include('partials.app.billing-banner')
                    @endunless

                    @if (filled($title) || (isset($actions) && $actions->isNotEmpty()))
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            @if (filled($title))
                                <h1 class="text-2xl font-semibold text-stone-900">{{ $title }}</h1>
                            @endif

                            @if (isset($actions) && $actions->isNotEmpty())
                                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                            @endif
                        </div>
                    @endif

                    {{ $slot }}
                </main>

                @unless ($isAdmin)
                    <footer class="border-t border-stone-200 px-4 py-4 text-xs text-stone-500 sm:px-6 lg:px-8">
                        @include('partials.legal-links', ['class' => 'flex flex-wrap gap-x-4 gap-y-1'])
                    </footer>
                @endunless
            </div>
        </div>

        @unless ($isAdmin)
            @include('partials.app.feedback-dialog')
        @endunless
    </body>
</html>
