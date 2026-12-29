{{--
    Modern: a dark, bold one-page site with glowing gradients and a floating header.

    Page chrome (P2-08), from the theme: $header (HeaderLayout) arranges the floating header: the
    name at the start with the menu at the end, the name centred over a second pill with the
    menu, or the name and a menu button only. $stickyHeader keeps it floating at the top. Below
    md, and in the minimal header on every screen, the menu opens from a menu button
    (sites/partials/menu-button and menu-panel). $footer (FooterLayout): simple leaves the social
    section where it is; columns closes the page with sites/partials/footer-columns.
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
    $toggleClass = 'inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-line text-ink transition hover:bg-white/5';
    $buttonClass = 'site-button inline-flex shrink-0 items-center gap-2 rounded-full bg-ink px-5 py-2 text-sm font-semibold text-page transition hover:opacity-90';
    $languageClass = 'inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-sm text-muted transition hover:bg-white/5 hover:text-ink';
@endphp

<div class="relative isolate overflow-x-clip">
    <header
        x-data="{ open: false }"
        x-on:keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }"
        @class(['sticky top-0' => $stickyHeader, 'z-40 px-4 pt-4'])
    >
        <div @class(['mx-auto flex h-14 max-w-6xl items-center justify-between gap-6 rounded-full border border-line bg-surface/70 ps-5 pe-2 backdrop-blur-xl', 'md:justify-center md:pe-5' => $centered])>
            <a href="#top" class="flex items-center gap-2 font-heading font-semibold">
                <span class="size-2.5 rounded-full bg-linear-to-br from-primary to-accent"></span>
                <span dir="auto">{{ $siteName }}</span>
            </a>

            @unless ($onlyButton || $centered)
                <nav class="hidden items-center gap-1 text-sm text-muted md:flex">
                    @foreach ($nav as $item)
                        <a href="#{{ $item['anchor'] }}" class="rounded-full px-4 py-2 transition hover:bg-white/5 hover:text-ink">{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            @endunless

            <div @class(['flex shrink-0 items-center gap-2', 'md:hidden' => $centered])>
                @unless ($onlyButton || $centered)
                    @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'hidden items-center gap-1 md:flex', 'linkClass' => $languageClass])
                @endunless

                @if ($headerButton && ! $onlyButton && ! $centered)
                    <x-sites.header-button :button="$headerButton" :site="$site" :class="$buttonClass" />
                @elseif (! $hasMenu)
                    <span></span>
                @endif

                @if ($hasMenu && ($onlyButton || $centered || $nav !== [] || $languageLinks !== []))
                    @include('sites.partials.menu-button', ['site' => $site, 'class' => $onlyButton ? $toggleClass : $toggleClass.' md:hidden'])
                @endif
            </div>
        </div>

        @if ($centered && ($nav !== [] || $headerButton || $languageLinks !== []))
            <div class="mx-auto mt-2 hidden w-fit max-w-6xl flex-wrap items-center justify-center gap-1 rounded-full border border-line bg-surface/70 p-1 text-sm text-muted backdrop-blur-xl md:flex">
                <nav class="flex flex-wrap items-center justify-center gap-1">
                    @foreach ($nav as $item)
                        <a href="#{{ $item['anchor'] }}" class="rounded-full px-4 py-2 transition hover:bg-white/5 hover:text-ink">{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'flex items-center gap-1', 'linkClass' => $languageClass])

                @if ($headerButton)
                    <x-sites.header-button :button="$headerButton" :site="$site" :class="$buttonClass" />
                @endif
            </div>
        @endif

        @if ($hasMenu)
            @include('sites.partials.menu-panel', [
                'nav' => $nav,
                'headerButton' => $headerButton,
                'site' => $site,
                'languageLinks' => $languageLinks,
                'panelClass' => 'mx-auto mt-2 max-h-[calc(100dvh-6rem)] max-w-6xl overflow-y-auto rounded-3xl border border-line bg-surface/95 backdrop-blur-xl'.($onlyButton ? '' : ' md:hidden'),
                'linkClass' => 'rounded-full px-4 py-3 font-medium transition hover:bg-white/5',
                'buttonClass' => 'site-button mt-2 inline-flex items-center justify-center gap-2 rounded-full bg-ink px-5 py-3 text-sm font-semibold text-page',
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
</div>
