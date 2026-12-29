{{--
    Tech: an IT-services site on a light page, with navy blocks (tech-night) at the top and bottom.

    - A skip link to the content.
    - A top bar with the public phone and email from the profile, its location and social links;
      only when there is a phone or an email, and only from tablet width up.
    - A sticky header: the photo or initial and the name, the menu ($nav), the main button
      ($headerButton, "Get a quote" when it leads to the contact form), and a menu button on
      small screens (Alpine; Escape closes it and returns focus to the button).
    - A footer in columns: the name with a line from the profile, quick links, contact details.
      The first social section closes the footer (its links, note and copyright); without one,
      the footer lists the social links and prints the copyright itself.
    - A back-to-top button once the page has scrolled.

    Page chrome (P2-08), from the theme: $header (HeaderLayout) arranges the header: the name at
    the start with the menu and the main button at the end, the name centred over a centred menu,
    or the name and the menu button only, whose panel then opens on every screen. $stickyHeader
    keeps it at the top. $footer (FooterLayout): columns is the footer above; simple keeps only
    its closing band (the social section, else the copyright line). $languageLinks: the page in
    its other languages, in the header and in the menu (sites/partials/language-links).
--}}
@php
    $header ??= \App\Modules\Sites\Enums\HeaderLayout::Start;
    $stickyHeader ??= true;
    $footer ??= \App\Modules\Sites\Enums\FooterLayout::Columns;
    $languageLinks ??= [];
    $onlyButton = $header === \App\Modules\Sites\Enums\HeaderLayout::Minimal;
    $centered = $header === \App\Modules\Sites\Enums\HeaderLayout::Centered;
    $columns = $footer === \App\Modules\Sites\Enums\FooterLayout::Columns;
    $hasMenu = $nav !== [] || $headerButton || $languageLinks !== [];
    $languageClass = 'inline-flex items-center gap-1.5 rounded-site px-3 py-2 text-sm font-medium text-muted transition hover:bg-surface hover:text-ink';
    $language = $site->locale->value;
    $profile = $site->profile;
    $email = filled($profile?->publicEmail) ? $profile->publicEmail : null;
    $phone = filled($profile?->publicPhone) ? $profile->publicPhone : null;
    $dial = $phone !== null ? preg_replace('/[^\d+]/', '', $phone) : null;
    $location = filled($profile?->location) ? $profile->location : null;
    $links = $profile->socialLinks ?? [];
    $logo = $profile?->thumbnailUrl ?? $profile?->avatarUrl;
    $initial = mb_strtoupper(mb_substr(trim($siteName), 0, 1));
    $blurb = filled($profile?->bio) ? \Illuminate\Support\Str::limit($profile->bio, 180) : $profile?->headline;
    $social = collect($sections)->firstWhere('type', 'social');
    $content = collect($sections)->reject(fn ($section): bool => $section === $social)->values();
    $menuLabel = __('site.layout.menu', [], $language);
    $rights = explode(':year', __('site.footer.rights', ['name' => $siteName], $language), 2);
    $ctaLabel = $headerButton?->action->value === 'contact' ? __('site.layout.cta', [], $language) : $headerButton?->label;
@endphp

<a href="#top" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-site focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-on-primary">{{ __('site.layout.skip', [], $language) }}</a>

@if ($email !== null || $phone !== null)
    <div data-tech-bar class="tech-night hidden border-b border-line text-sm md:block">
        <div class="mx-auto flex h-10 max-w-6xl items-center justify-between gap-6 px-6">
            <ul aria-label="{{ __('site.layout.contact_bar', [], $language) }}" class="flex min-w-0 items-center gap-6 text-muted">
                @if ($phone !== null)
                    <li>
                        <a href="tel:{{ $dial }}" class="inline-flex items-center gap-2 transition hover:text-ink">
                            <x-ui.icon name="phone" class="size-4 text-accent" />
                            <span class="sr-only">{{ __('site.contact.phone', [], $language) }}</span>
                            <bdi dir="ltr">{{ $phone }}</bdi>
                        </a>
                    </li>
                @endif
                @if ($email !== null)
                    <li class="min-w-0">
                        <a href="mailto:{{ $email }}" class="inline-flex max-w-full items-center gap-2 transition hover:text-ink">
                            <x-ui.icon name="inbox" class="size-4 text-accent" />
                            <span class="sr-only">{{ __('site.contact.email', [], $language) }}</span>
                            <bdi dir="ltr" class="truncate">{{ $email }}</bdi>
                        </a>
                    </li>
                @endif
                @if ($location !== null)
                    <li class="hidden items-center gap-2 lg:inline-flex">
                        <x-ui.icon name="globe" class="size-4 text-accent" />
                        <span dir="auto">{{ $location }}</span>
                    </li>
                @endif
            </ul>

            @if ($links !== [])
                <ul class="flex shrink-0 items-center gap-5 text-muted">
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="transition hover:text-ink">
                                {{ $link->label }}<span class="sr-only"> {{ __('site.new_tab', [], $language) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif

<header
    x-data="{ open: false }"
    x-on:keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }"
    @class(['sticky top-0' => $stickyHeader, 'z-40 border-b border-line bg-page/95 backdrop-blur'])
>
    <div @class(['mx-auto flex max-w-6xl items-center justify-between gap-4 px-6', 'h-18' => ! $centered, 'h-18 lg:h-auto lg:flex-col lg:justify-center lg:gap-3 lg:py-4' => $centered])>
        <a href="#top" class="flex min-w-0 items-center gap-3 font-heading text-lg font-bold">
            @if ($logo)
                <img src="{{ $logo }}" alt="" class="size-9 shrink-0 rounded-site object-cover">
            @else
                <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-site bg-linear-to-br from-primary to-accent text-base text-on-primary">{{ $initial }}</span>
            @endif
            <span dir="auto" class="truncate">{{ $siteName }}</span>
        </a>

        @if ($centered)
            <div class="hidden flex-wrap items-center justify-center gap-2 lg:flex">
                @if ($nav !== [])
                    <nav aria-label="{{ $menuLabel }}">
                        <ul class="flex flex-wrap items-center justify-center gap-1">
                            @foreach ($nav as $item)
                                <li>
                                    <a href="#{{ $item['anchor'] }}" dir="auto" class="rounded-site px-3 py-2 text-sm font-medium text-muted transition hover:bg-surface hover:text-ink">{{ $item['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'flex items-center gap-1', 'linkClass' => $languageClass])

                @if ($headerButton)
                    <x-sites.header-button :button="$headerButton" :site="$site" data-tech-cta class="site-button ms-2 inline-flex items-center gap-2 rounded-site bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        <span dir="auto">{{ $ctaLabel }}</span>
                        <x-ui.icon name="arrow-end" class="size-4" />
                    </x-sites.header-button>
                @endif
            </div>
        @elseif ($nav !== [] && ! $onlyButton)
            <nav aria-label="{{ $menuLabel }}" class="hidden lg:block">
                <ul class="flex items-center gap-1">
                    @foreach ($nav as $item)
                        <li>
                            <a href="#{{ $item['anchor'] }}" dir="auto" class="rounded-site px-3 py-2 text-sm font-medium text-muted transition hover:bg-surface hover:text-ink">{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div @class(['flex shrink-0 items-center gap-2', 'lg:hidden' => $centered])>
            @unless ($onlyButton || $centered)
                @include('sites.partials.language-links', ['languageLinks' => $languageLinks, 'site' => $site, 'class' => 'hidden items-center gap-1 lg:flex', 'linkClass' => $languageClass])
            @endunless

            @if ($headerButton && ! $onlyButton && ! $centered)
                <x-sites.header-button :button="$headerButton" :site="$site" data-tech-cta class="site-button hidden items-center gap-2 rounded-site bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary sm:inline-flex">
                    <span dir="auto">{{ $ctaLabel }}</span>
                    <x-ui.icon name="arrow-end" class="size-4" />
                </x-sites.header-button>
            @endif

            @if ($hasMenu)
                <button
                    type="button"
                    x-ref="toggle"
                    data-menu-button
                    x-on:click="open = ! open"
                    aria-controls="site-menu"
                    aria-expanded="false"
                    x-bind:aria-expanded="open.toString()"
                    @class(['inline-flex size-11 items-center justify-center rounded-site border border-line text-ink transition hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary', 'lg:hidden' => ! $onlyButton])
                >
                    <span class="sr-only" x-text="open ? @js(__('site.layout.close_menu', [], $language)) : @js(__('site.layout.open_menu', [], $language))">{{ __('site.layout.open_menu', [], $language) }}</span>
                    <x-ui.icon name="menu" class="size-5" x-show="! open" />
                    <x-ui.icon name="x" class="size-5" x-show="open" x-cloak />
                </button>
            @endif
        </div>
    </div>

    @if ($hasMenu)
        <div id="site-menu" x-show="open" x-cloak x-transition.opacity @class(['max-h-[calc(100dvh-4.5rem)] overflow-y-auto border-t border-line bg-page', 'lg:hidden' => ! $onlyButton])>
            <nav aria-label="{{ $menuLabel }}" class="mx-auto flex max-w-6xl flex-col gap-1 px-6 py-4">
                @foreach ($nav as $item)
                    <a href="#{{ $item['anchor'] }}" x-on:click="open = false" dir="auto" class="rounded-site px-3 py-3 font-medium transition hover:bg-surface hover:text-primary">{{ $item['label'] }}</a>
                @endforeach

                @if ($headerButton)
                    <x-sites.header-button :button="$headerButton" :site="$site" x-on:click="open = false" class="site-button mt-2 inline-flex items-center justify-center gap-2 rounded-site bg-primary px-5 py-3 text-sm font-semibold text-on-primary">
                        <span dir="auto">{{ $ctaLabel }}</span>
                        <x-ui.icon name="arrow-end" class="size-4" />
                    </x-sites.header-button>
                @endif

                @if ($phone !== null || $email !== null)
                    <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 border-t border-line pt-4 text-sm text-muted">
                        @if ($phone !== null)
                            <a href="tel:{{ $dial }}" class="inline-flex items-center gap-2 hover:text-ink"><x-ui.icon name="phone" class="size-4 text-primary" /><bdi dir="ltr">{{ $phone }}</bdi></a>
                        @endif
                        @if ($email !== null)
                            <a href="mailto:{{ $email }}" class="inline-flex min-w-0 items-center gap-2 hover:text-ink"><x-ui.icon name="inbox" class="size-4 text-primary" /><bdi dir="ltr" class="truncate">{{ $email }}</bdi></a>
                        @endif
                    </div>
                @endif
            </nav>

            @include('sites.partials.language-links', [
                'languageLinks' => $languageLinks,
                'site' => $site,
                'class' => 'mx-auto flex max-w-6xl flex-wrap gap-2 border-t border-line px-6 py-4',
                'linkClass' => $languageClass,
            ])
        </div>
    @endif
</header>

<main id="top" class="scroll-mt-(--site-anchor-offset) overflow-x-clip">
    @foreach ($content as $section)
        {{ $section->html }}
    @endforeach
</main>

<footer class="tech-night">
    @if ($columns)
    <div data-site-footer="columns" class="relative isolate overflow-hidden">
        <div aria-hidden="true" class="tech-dots pointer-events-none absolute end-0 top-0 -z-10 h-40 w-72 opacity-40"></div>

        <div @class(['mx-auto grid max-w-6xl gap-10 px-6 pt-14 sm:grid-cols-2 lg:grid-cols-12 lg:gap-12', 'pb-4' => $social !== null, 'pb-14' => $social === null])>
            <div class="flex flex-col gap-4 sm:col-span-2 lg:col-span-5">
                <p class="flex items-center gap-3 font-heading text-xl font-bold">
                    <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-site bg-primary text-base text-on-primary">{{ $initial }}</span>
                    <span dir="auto">{{ $siteName }}</span>
                </p>
                @if (filled($blurb))
                    <p dir="auto" class="max-w-md leading-relaxed text-muted">{{ $blurb }}</p>
                @endif
            </div>

            @if ($nav !== [])
                <nav aria-labelledby="site-footer-links" class="flex flex-col gap-4 lg:col-span-3">
                    <h2 id="site-footer-links" class="font-heading text-sm font-semibold text-accent">{{ __('site.layout.footer_links', [], $language) }}</h2>
                    <ul class="flex flex-col gap-2.5">
                        @foreach ($nav as $item)
                            <li><a href="#{{ $item['anchor'] }}" dir="auto" class="text-muted transition hover:text-ink">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            @if ($phone !== null || $email !== null || $location !== null)
                <div class="flex flex-col gap-4 lg:col-span-4">
                    <h2 class="font-heading text-sm font-semibold text-accent">{{ __('site.layout.footer_contact', [], $language) }}</h2>
                    <ul class="flex flex-col gap-3 text-muted">
                        @if ($phone !== null)
                            <li><a href="tel:{{ $dial }}" class="inline-flex items-center gap-3 transition hover:text-ink"><x-ui.icon name="phone" class="size-5 text-accent" /><bdi dir="ltr">{{ $phone }}</bdi></a></li>
                        @endif
                        @if ($email !== null)
                            <li class="min-w-0"><a href="mailto:{{ $email }}" class="inline-flex max-w-full items-center gap-3 transition hover:text-ink"><x-ui.icon name="inbox" class="size-5 text-accent" /><bdi dir="ltr" class="truncate">{{ $email }}</bdi></a></li>
                        @endif
                        @if ($location !== null)
                            <li class="inline-flex items-center gap-3"><x-ui.icon name="globe" class="size-5 text-accent" /><span dir="auto">{{ $location }}</span></li>
                        @endif
                    </ul>
                </div>
            @endif

            @if ($social === null && $links !== [])
                <div class="flex flex-col gap-4 sm:col-span-2 lg:col-span-12">
                    <h2 class="font-heading text-sm font-semibold text-accent">{{ __('site.layout.footer_follow', [], $language) }}</h2>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($links as $link)
                            <li><a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="inline-flex rounded-site border border-line px-4 py-2 text-sm font-medium transition hover:border-accent hover:text-accent">{{ $link->label }}<span class="sr-only"> {{ __('site.new_tab', [], $language) }}</span></a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
    @endif

    @if ($social)
        {{ $social->html }}
    @else
        <div class="border-t border-line">
            <p class="mx-auto max-w-6xl px-6 py-6 text-sm text-muted">{{ $rights[0] }}<bdi>{{ now()->year }}</bdi>{{ $rights[1] ?? '' }}</p>
        </div>
    @endif
</footer>

<a
    href="#top"
    data-back-to-top
    x-data="{ shown: false }"
    x-init="shown = window.scrollY > 640"
    x-on:scroll.window.passive="shown = window.scrollY > 640"
    x-show="shown"
    x-cloak
    x-transition.opacity
    class="fixed end-4 bottom-4 z-30 inline-flex size-11 items-center justify-center rounded-full bg-primary text-on-primary shadow-lg shadow-ink/20 transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
>
    <span class="sr-only">{{ __('site.layout.back_to_top', [], $language) }}</span>
    <x-ui.icon name="chevron-up" class="size-5" />
</a>
