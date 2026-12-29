{{--
    Minimal: a calm, editorial one-page site with a slim header.

    Page chrome (P2-08), from the theme: $header (HeaderLayout) arranges the header: the name at
    the start with the menu at the end, the name centred over a centred menu, or the name and a
    menu button only. $stickyHeader keeps it at the top. Below sm, and in the minimal header on
    every screen, the menu opens from a menu button (sites/partials/menu-button and menu-panel).
    $footer (FooterLayout): simple leaves the social section where it is; columns closes the page
    with sites/partials/footer-columns, which the first social section ends.
    $languageLinks: the page in its other languages (sites/partials/language-links).
--}}
@php
    $header ??= \App\Modules\Sites\Enums\HeaderLayout::Start;
    $stickyHeader ??= true;
    $footer ??= \App\Modules\Sites\Enums\FooterLayout::Simple;
    $languageLinks ??= [];
    $onlyButton = $header === \App\Modules\Sites\Enums\HeaderLayout::Minimal;
    $centered = $header === \App\Modules\Sites\Enums\HeaderLayout::Centered;
    $social = $footer === \App\Modules\Sites\Enums\FooterLayout::Columns ? collect($sections)->firstWhere('type', 'social') : null;
    $content = collect($sections)->reject(fn ($section): bool => $section === $social)->values();
    $hasMenu = $nav !== [] || $headerButton || $languageLinks !== [];
    $toggleClass = 'inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-line transition hover:border-ink';
    $languageClass = 'inline-flex items-center gap-1.5 text-sm text-muted transition hover:text-ink';
@endphp

<header
    x-data="{ open: false }"
    x-on:keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }"
    @class(['z-40 border-b border-line/70 bg-page/85 backdrop-blur', 'sticky top-0' => $stickyHeader])
>
    @if ($centered)
        <div class="mx-auto flex max-w-5xl flex-col items-center gap-3 px-6 py-4">
            <div class="flex w-full items-center justify-between gap-4 sm:justify-center">
                <a href="#top" class="font-heading text-lg font-semibold" dir="auto">{{ $siteName }}</a>
                @if ($hasMenu)
                    @include('sites.partials.menu-button', ['site' => $site, 'class' => $toggleClass.' sm:hidden'])
                @endif
            </div>

            <div class="hidden flex-wrap items-center justify-center gap-x-8 gap-y-2 text-sm text-muted sm:flex">
                <nav class="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                    @foreach ($nav as $item)
                        <a href="#{{ $item['anchor'] }}" class="transition hover:text-ink">{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                @if ($headerButton && ! $headerButton->inMenu)
                    <x-sites.header-button :button="$headerButton" :site="$site" class="site-button-secondary inline-flex shrink-0 items-center gap-2 rounded-full border border-line px-4 py-1.5 text-sm font-medium text-ink transition hover:border-ink" />
                @endif

                @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'flex items-center gap-3', 'linkClass' => $languageClass])
            </div>
        </div>
    @else
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-6 px-6">
            <a href="#top" class="font-heading text-base font-semibold" dir="auto">{{ $siteName }}</a>

            @unless ($onlyButton)
                <nav class="hidden items-center gap-8 text-sm text-muted sm:flex">
                    @foreach ($nav as $item)
                        <a href="#{{ $item['anchor'] }}" class="transition hover:text-ink">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            @endunless

            <div class="flex shrink-0 items-center gap-3">
                @if ($headerButton && ! $onlyButton)
                    <x-sites.header-button :button="$headerButton" :site="$site" @class(['site-button-secondary inline-flex shrink-0 items-center gap-2 rounded-full border border-line px-4 py-1.5 text-sm font-medium transition hover:border-ink', 'sm:hidden' => $headerButton->inMenu]) />
                @endif

                @unless ($onlyButton)
                    @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'hidden items-center gap-3 sm:flex', 'linkClass' => $languageClass])
                @endunless

                @if ($hasMenu && ($onlyButton || $nav !== [] || $languageLinks !== []))
                    @include('sites.partials.menu-button', ['site' => $site, 'class' => $onlyButton ? $toggleClass : $toggleClass.' sm:hidden'])
                @endif
            </div>
        </div>
    @endif

    @if ($hasMenu)
        @include('sites.partials.menu-panel', [
            'nav' => $nav,
            'headerButton' => $headerButton,
            'site' => $site,
            'languageLinks' => $languageLinks,
            'panelClass' => 'max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-line/70 bg-page'.($onlyButton ? '' : ' sm:hidden'),
            'linkClass' => 'rounded-site px-3 py-3 font-medium transition hover:bg-surface',
            'buttonClass' => 'site-button mt-2 inline-flex items-center justify-center gap-2 rounded-site bg-primary px-5 py-3 text-sm font-semibold text-on-primary',
        ])
    @endif
</header>

<main id="top">
    @foreach ($content as $section)
        {{ $section->html }}
    @endforeach
</main>

@if ($footer === \App\Modules\Sites\Enums\FooterLayout::Columns)
    @include('sites.partials.footer-columns', ['site' => $site, 'siteName' => $siteName, 'nav' => $nav, 'social' => $social, 'class' => 'border-t border-line bg-surface'])
@endif
