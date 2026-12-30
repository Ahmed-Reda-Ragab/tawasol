{{--
    vCard: a personal card. The first hero and the first social section form the side column;
    every other section becomes a tab in the main card (Alpine), so the page stays short.

    Tabs are keyed by the section anchors (unique on the page) and labelled with their menu
    labels. Any link to a tab's anchor (the hero's button to #contact, a menu link) opens that tab.
    A floating section (the WhatsApp button) is no tab: it is drawn after the card, on every tab.
    The header's main button ($headerButton, P1-45) ends the row of tabs, after the links to the
    page in its other languages ($languageLinks, P2-09).

    Page chrome (P2-08), from the theme: the row of tabs is this theme's header. $header
    (HeaderLayout) puts the tabs at the start, centres them, or hides them behind a menu button
    that lists them; $stickyHeader (off by default) keeps the row at the top of the screen while
    the card scrolls. $footer (FooterLayout): simple keeps the social section in the side column;
    columns moves it under the card, closing sites/partials/footer-columns.
--}}
@php
    $header ??= \App\Modules\Sites\Enums\HeaderLayout::Start;
    $stickyHeader ??= false;
    $footer ??= \App\Modules\Sites\Enums\FooterLayout::Simple;
    $languageLinks ??= [];
    $onlyButton = $header === \App\Modules\Sites\Enums\HeaderLayout::Minimal;
    $centered = $header === \App\Modules\Sites\Enums\HeaderLayout::Centered;
    $columns = $footer === \App\Modules\Sites\Enums\FooterLayout::Columns;
    $hero = collect($sections)->firstWhere('type', 'hero');
    $social = collect($sections)->firstWhere('type', 'social');
    $floating = collect($sections)->filter(fn ($section): bool => $section->floats())->values();
    $panels = collect($sections)->reject(fn ($section): bool => $section === $hero || $section === $social || $section->floats())->values();
    $menuNav = $panels->map(fn ($panel): array => ['anchor' => $panel->anchor, 'label' => $panel->menuLabel])->all();
@endphp

<div
    x-data="{
        tab: @js($panels->first()?->anchor),
        menuOpen: false,
        anchors: @js($panels->pluck('anchor')->all()),
        open(hash) {
            const anchor = hash.startsWith('#') ? hash.slice(1) : '';

            if (this.anchors.includes(anchor)) {
                this.tab = anchor;
                this.menuOpen = false;
                this.$nextTick(() => document.getElementById(anchor)?.scrollIntoView());
            }
        },
        follow(event) {
            const href = event.target.closest('a')?.getAttribute('href') ?? '';

            if (href.startsWith('#') || href.startsWith('?')) {
                this.open(href.includes('#') ? href.slice(href.indexOf('#')) : '');
            }
        },
    }"
    x-init="open(location.hash)"
    x-on:click="follow($event)"
    x-on:keydown.escape.window="if (menuOpen) { menuOpen = false; $refs.toggle.focus() }"
    class="relative isolate min-h-screen px-4 py-6 sm:px-6 lg:py-14"
>
    <div aria-hidden="true" class="absolute inset-x-0 top-0 -z-10 h-80 bg-linear-to-br from-primary to-accent"></div>
    <div aria-hidden="true" class="absolute inset-x-0 top-0 -z-10 h-80 bg-[radial-gradient(circle_at_1px_1px,rgb(255_255_255/0.18)_1px,transparent_0)] bg-[size:22px_22px]"></div>

    <div class="mx-auto grid max-w-6xl items-start gap-6 lg:grid-cols-[21rem_1fr]">
        @if ($hero)
            <div class="lg:col-start-1 lg:row-start-1">{{ $hero->html }}</div>
        @endif

        <main id="top" @class(['rounded-site bg-surface shadow-xl shadow-ink/10 lg:col-start-2 lg:row-span-2 lg:row-start-1', 'overflow-clip' => $stickyHeader, 'overflow-hidden' => ! $stickyHeader])>
            @if ($panels->count() > 1 || $headerButton || $languageLinks !== [])
                <div @class(['relative flex items-end gap-3 border-b border-line px-4 pt-4 sm:px-8', 'sticky top-0 z-30 rounded-t-site bg-surface' => $stickyHeader, 'pb-3' => $onlyButton])>
                    @if ($onlyButton && $panels->count() > 1)
                        <button
                            type="button"
                            x-ref="toggle"
                            x-on:click="menuOpen = ! menuOpen"
                            aria-controls="site-menu"
                            aria-expanded="false"
                            x-bind:aria-expanded="menuOpen.toString()"
                            data-menu-button
                            class="inline-flex items-center gap-2 rounded-full border border-line px-4 py-1.5 text-sm font-bold text-ink transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        >
                            <x-ui.icon name="menu" class="size-4" />
                            <span x-text="@js($panels->pluck('menuLabel', 'anchor')->all())[tab] ?? ''">{{ $panels->first()?->menuLabel }}</span>
                            <span class="sr-only">· {{ __('site.layout.open_menu', [], $site->locale->value) }}</span>
                        </button>

                        <nav id="site-menu" aria-label="{{ __('site.layout.menu', [], $site->locale->value) }}" x-show="menuOpen" x-cloak x-transition.opacity x-on:click.outside="menuOpen = false" class="absolute start-4 top-full z-30 mt-2 flex min-w-56 flex-col gap-1 rounded-site border border-line bg-surface p-2 shadow-xl shadow-ink/10 sm:start-8">
                            @foreach ($menuNav as $item)
                                <a href="#{{ $item['anchor'] }}" dir="auto" x-bind:aria-current="tab === @js($item['anchor']) ? 'true' : null" class="rounded-site px-3 py-2 text-sm font-semibold text-muted transition hover:bg-page hover:text-ink">{{ $item['label'] }}</a>
                            @endforeach
                        </nav>

                        <span class="flex-1"></span>
                    @elseif ($panels->count() > 1)
                        <nav role="tablist" @class(['flex min-w-0 flex-1 gap-1 overflow-x-auto', 'justify-center' => $centered])>
                            @foreach ($panels as $panel)
                                <button
                                    type="button"
                                    role="tab"
                                    x-on:click="tab = @js($panel->anchor)"
                                    x-bind:aria-selected="tab === @js($panel->anchor)"
                                    x-bind:class="{ 'border-primary text-primary-ink': tab === @js($panel->anchor), 'border-transparent text-muted hover:text-ink': tab !== @js($panel->anchor) }"
                                    @class(['-mb-px shrink-0 border-b-2 px-4 pb-3 text-sm font-bold transition', 'border-primary text-primary-ink' => $loop->first, 'border-transparent text-muted' => ! $loop->first])
                                >{{ $panel->menuLabel }}</button>
                            @endforeach
                        </nav>
                    @else
                        <span class="flex-1"></span>
                    @endif

                    @include('sites.partials.language-links', [
                        'languageLinks' => $languageLinks,
                        'site' => $site,
                        'class' => $onlyButton ? 'flex shrink-0 items-center gap-1' : 'mb-3 flex shrink-0 items-center gap-1',
                        'linkClass' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold text-muted transition hover:bg-page hover:text-ink',
                    ])

                    @if ($headerButton)
                        <x-sites.header-button :button="$headerButton" :site="$site" @class(['site-button inline-flex shrink-0 items-center gap-1.5 rounded-full bg-primary px-4 py-1.5 text-xs font-bold text-on-primary shadow-sm shadow-primary/30 transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary', 'mb-3' => ! $onlyButton]) />
                    @endif
                </div>
            @endif

            @foreach ($panels as $panel)
                <div role="tabpanel" x-show="tab === @js($panel->anchor)" @unless ($loop->first) x-cloak @endunless class="p-6 sm:p-10">
                    {{ $panel->html }}
                </div>
            @endforeach
        </main>

        @if ($social && ! $columns)
            <div class="lg:col-start-1 lg:row-start-2">{{ $social->html }}</div>
        @endif
    </div>

    @if ($columns)
        @include('sites.partials.footer-columns', [
            'site' => $site,
            'siteName' => $siteName,
            'nav' => $menuNav,
            'social' => $social,
            'class' => 'mx-auto mt-6 max-w-6xl overflow-hidden rounded-site bg-surface shadow-xl shadow-ink/10',
        ])
    @endif

    @foreach ($floating as $section)
        {{ $section->html }}
    @endforeach
</div>
