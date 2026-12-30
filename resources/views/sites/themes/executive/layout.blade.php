{{--
    Executive: a formal, classic site in navy and gold with serif headings.

    Page chrome (P2-08), from the theme: $header (HeaderLayout) arranges the header under its
    navy rule: the name at the start with the menu at the end, the name centred over a centred
    menu, or the name and a menu button only. $stickyHeader (off by default) keeps it at the top.
    Below md, and in the minimal header on every screen, the menu opens from a menu button
    (sites/partials/menu-button and menu-panel). $footer (FooterLayout): simple leaves the social
    section where it is; columns closes the page with sites/partials/footer-columns.
    $languageLinks: the page in its other languages (sites/partials/language-links).
--}}
@php
    $header ??= \App\Modules\Sites\Enums\HeaderLayout::Start;
    $stickyHeader ??= false;
    $footer ??= \App\Modules\Sites\Enums\FooterLayout::Simple;
    $languageLinks ??= [];
    $onlyButton = $header === \App\Modules\Sites\Enums\HeaderLayout::Minimal;
    $centered = $header === \App\Modules\Sites\Enums\HeaderLayout::Centered;
    $social = $footer === \App\Modules\Sites\Enums\FooterLayout::Columns ? collect($sections)->firstWhere('type', 'social') : null;
    $content = collect($sections)->reject(fn ($section): bool => $section === $social)->values();
    $hasMenu = $nav !== [] || $headerButton || $languageLinks !== [];
    $toggleClass = 'inline-flex size-10 shrink-0 items-center justify-center rounded-site border border-line text-primary-ink transition hover:border-primary';
    $buttonClass = 'site-button-secondary inline-flex shrink-0 items-center gap-2 rounded-site border border-primary px-4 py-2 text-sm font-semibold text-primary-ink transition hover:bg-primary hover:text-on-primary';
    $linkClass = 'border-b border-transparent py-1 transition hover:border-accent hover:text-primary-ink';
    $languageClass = 'inline-flex items-center gap-1.5 text-sm font-medium transition hover:text-primary-ink';
@endphp

<header
    x-data="{ open: false }"
    x-on:keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }"
    @class(['sticky top-0 z-40' => $stickyHeader, 'border-b border-line bg-page'])
>
    <div class="h-1 bg-primary"></div>

    @if ($centered)
        <div class="mx-auto flex max-w-6xl flex-col items-center gap-4 px-6 py-5">
            <div class="flex w-full items-center justify-between gap-4 md:justify-center">
                <a href="#top" class="font-heading text-2xl font-bold text-primary" dir="auto">{{ $siteName }}</a>
                @if ($hasMenu)
                    @include('sites.partials.menu-button', ['site' => $site, 'class' => $toggleClass.' md:hidden'])
                @endif
            </div>

            <div class="hidden w-full flex-wrap items-center justify-center gap-x-9 gap-y-2 border-t border-line pt-4 text-sm font-medium md:flex">
                <nav class="flex flex-wrap items-center justify-center gap-x-9 gap-y-2">
                    @foreach ($nav as $item)
                        <a href="#{{ $item['anchor'] }}" class="{{ $linkClass }}">{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                @if ($headerButton && ! $headerButton->inMenu)
                    <x-sites.header-button :button="$headerButton" :site="$site" :class="$buttonClass" />
                @endif

                @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'flex items-center gap-4', 'linkClass' => $languageClass])
            </div>
        </div>
    @else
        <div class="mx-auto flex h-20 max-w-6xl items-center justify-between gap-6 px-6">
            <a href="#top" class="font-heading text-2xl font-bold text-primary" dir="auto">{{ $siteName }}</a>

            @unless ($onlyButton)
                <nav class="hidden items-center gap-9 text-sm font-medium md:flex">
                    @foreach ($nav as $item)
                        <a href="#{{ $item['anchor'] }}" class="{{ $linkClass }}">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            @endunless

            <div class="flex shrink-0 items-center gap-4">
                @unless ($onlyButton)
                    @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'hidden items-center gap-4 md:flex', 'linkClass' => $languageClass])
                @endunless

                @if ($headerButton && ! $onlyButton)
                    <x-sites.header-button :button="$headerButton" :site="$site" @class([$buttonClass, 'md:hidden' => $headerButton->inMenu]) />
                @endif

                @if ($hasMenu && ($onlyButton || $nav !== [] || $languageLinks !== []))
                    @include('sites.partials.menu-button', ['site' => $site, 'class' => $onlyButton ? $toggleClass : $toggleClass.' md:hidden'])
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
            'panelClass' => 'max-h-[calc(100dvh-5.25rem)] overflow-y-auto border-t border-line bg-page'.($onlyButton ? '' : ' md:hidden'),
            'linkClass' => 'border-b border-line py-3 font-medium transition hover:text-primary-ink',
            'buttonClass' => 'site-button mt-3 inline-flex items-center justify-center gap-2 rounded-site bg-primary px-5 py-3 text-sm font-semibold text-on-primary',
        ])
    @endif
</header>

<main id="top">
    @foreach ($content as $section)
        {{ $section->html }}
    @endforeach
</main>

@if ($footer === \App\Modules\Sites\Enums\FooterLayout::Columns)
    @include('sites.partials.footer-columns', ['site' => $site, 'siteName' => $siteName, 'nav' => $nav, 'social' => $social, 'class' => 'border-t-4 border-primary bg-surface'])
@endif
