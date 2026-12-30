{{--
    The footer in columns (P2-08, FooterLayout::Columns) for the themes that do not draw their
    own: the name with a line from the profile, the quick links ($nav), the public contact
    details and, without a social section, the social links and the copyright. The first
    social section, taken out of the page by the layout, closes it instead; it is a <footer>
    itself, so the columns are then a plain block before it (a footer may not hold another).
    Theme tokens only.

    $site (SiteContext), $siteName, $nav, $social (RenderedSection|null), $class (the footer's
    colours and border, from the theme).
--}}
@php
    $language = $site->locale->value;
    $profile = $site->profile;
    $email = filled($profile?->publicEmail) ? $profile->publicEmail : null;
    $phone = filled($profile?->publicPhone) ? $profile->publicPhone : null;
    $dial = $phone !== null ? preg_replace('/[^\d+]/', '', $phone) : null;
    $location = filled($profile?->location) ? $profile->location : null;
    $links = $profile->socialLinks ?? [];
    $blurb = filled($profile?->bio) ? \Illuminate\Support\Str::limit(strip_tags($profile->bio), 180) : $profile?->headline;
    $rights = explode(':year', __('site.footer.rights', ['name' => $siteName], $language), 2);
@endphp

<div data-site-footer="columns" class="{{ $class }}">
    <{{ $social ? 'div' : 'footer' }} @class(['mx-auto grid max-w-6xl gap-10 px-6 pt-14 sm:grid-cols-2 lg:grid-cols-12 lg:gap-12', 'pb-4' => $social !== null, 'pb-8' => $social === null])>
        <div class="flex flex-col gap-4 sm:col-span-2 lg:col-span-5">
            <p class="font-heading text-xl font-bold" dir="auto">{{ $siteName }}</p>
            @if (filled($blurb))
                <p dir="auto" class="max-w-md leading-relaxed text-muted">{{ $blurb }}</p>
            @endif
        </div>

        @if ($nav !== [])
            <nav aria-labelledby="site-footer-links" class="flex flex-col gap-4 lg:col-span-3">
                <h2 id="site-footer-links" class="font-heading text-sm font-semibold text-accent-ink">{{ __('site.layout.footer_links', [], $language) }}</h2>
                <ul class="flex flex-col gap-2.5">
                    @foreach ($nav as $item)
                        <li><a href="#{{ $item['anchor'] }}" dir="auto" class="text-muted transition hover:text-ink">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($phone !== null || $email !== null || $location !== null)
            <div class="flex flex-col gap-4 lg:col-span-4">
                <h2 class="font-heading text-sm font-semibold text-accent-ink">{{ __('site.layout.footer_contact', [], $language) }}</h2>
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
                <h2 class="font-heading text-sm font-semibold text-accent-ink">{{ __('site.layout.footer_follow', [], $language) }}</h2>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($links as $link)
                        <li><a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="inline-flex rounded-site border border-line px-4 py-2 text-sm font-medium transition hover:border-primary hover:text-primary-ink">{{ $link->label }}<span class="sr-only"> {{ __('site.new_tab', [], $language) }}</span></a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($social === null)
            <p class="border-t border-line pt-6 text-sm text-muted sm:col-span-2 lg:col-span-12">{{ $rights[0] }}<bdi>{{ now()->year }}</bdi>{{ $rights[1] ?? '' }}</p>
        @endif
    </{{ $social ? 'div' : 'footer' }}>

    @if ($social)
        {{ $social->html }}
    @endif
</div>
