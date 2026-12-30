{{--
    Tech · Hero, split: the eyebrow, title, subtitle and two buttons on the start side, the image on
    the end side in an offset frame with a dot grid, over a line grid and soft glows. The bottom edge is
    angled and rises toward the end side, so it mirrors in RTL (.tech-angle in resources/css/sites/tech.css).

    In the default tone the block is the theme's navy (tech-night); another tone colours it instead.
    The buttons' focus ring is the accent on the navy and the primary in other tones, 3:1 in both.
    Empty title and subtitle fall back to the live profile. Without an image the owner's preview shows
    where to upload one; a public page shows the profile photo instead when "show profile photo" is on.

    The floating badge introduces the owner (photo or initial, name, and headline or location) when
    "show profile photo" is on and the title is the owner's own words, so the name is not said twice.
--}}
@php
    $ring = $tone === 'default' ? 'focus-visible:outline-accent' : 'focus-visible:outline-primary';
    $profile = $site->profile;
    $title = filled($content['title'] ?? null) ? $content['title'] : $profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $profile?->headline;
    $uuid = $content['image'] ?? null;
    $hasImage = is_string($uuid) && $uuid !== '' && app(\App\Modules\Sites\Services\ImageSet::class)->find($uuid) !== null;
    $showPhoto = (bool) ($content['show_photo'] ?? false);
    $showAvatar = ! $hasImage && ! $site->preview && $showPhoto && filled($profile?->avatarUrl);
    $hasMedia = $hasImage || $site->preview || $showAvatar;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
    $badge = $hasMedia && ! $showAvatar && $showPhoto && $profile !== null && filled($content['title'] ?? null);
    $badgeLine = filled($content['subtitle'] ?? null) && filled($profile?->headline) ? $profile->headline : $profile?->location;
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="tech-hero relative bg-transparent">
    <div @class(['tech-panel tech-angle relative isolate overflow-hidden bg-page px-6 pt-16 text-ink sm:pt-24', 'tech-night' => $tone === 'default'])>
        @include('sites.themes.tech.partials.backdrop')

        <div class="@container mx-auto max-w-6xl">
            <div @class(['grid items-center gap-12', '@3xl:grid-cols-[1.05fr_1fr] @3xl:gap-16' => $hasMedia, 'max-w-3xl' => ! $hasMedia])>
                <div class="flex flex-col items-start gap-6">
                    @if (filled($content['eyebrow'] ?? null))
                        <p @class(['inline-flex max-w-full items-center gap-2 rounded-full border border-line bg-surface/60 px-3.5 py-1.5 text-sm font-semibold', 'text-accent' => $tone === 'default', 'text-primary-ink' => $tone !== 'default'])>
                            <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-accent"></span>
                            <span dir="auto">{{ $content['eyebrow'] }}</span>
                        </p>
                    @endif

                    @if (filled($title))
                        <h1 class="font-heading text-4xl leading-tight font-bold text-balance @3xl:text-5xl @5xl:text-6xl" dir="auto">{{ $title }}</h1>
                    @endif

                    @if (filled($subtitle))
                        <p class="max-w-xl text-lg leading-relaxed text-pretty text-muted @3xl:text-xl" dir="auto">{{ $subtitle }}</p>
                    @endif

                    @if ($hasButton || $hasSecondary || ($cv ?? null))
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            @if ($hasButton)
                                <a href="#contact" class="site-button inline-flex items-center gap-2 rounded-site bg-primary px-7 py-3.5 text-sm font-semibold text-on-primary shadow-lg shadow-primary/25 transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 {{ $ring }}">
                                    {{ $content['button_label'] }}
                                    <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                                </a>
                            @endif
                            @if ($hasSecondary)
                                <x-sites.link :href="$content['secondary_url']" dir="auto" class="site-button-secondary inline-flex items-center rounded-site border border-line bg-surface/40 px-7 py-3.5 text-sm font-semibold text-ink transition hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 {{ $ring }}">{{ $content['secondary_label'] }}</x-sites.link>
                            @endif
                            <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-site border border-line bg-surface/40 px-7 py-3.5 text-sm font-semibold text-ink transition hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 {{ $ring }}" />
                        </div>
                    @endif
                </div>

                @if ($hasMedia)
                    <div @class(['relative mx-auto w-full max-w-xl', 'pb-8 @3xl:pb-0' => $badge])>
                        <div aria-hidden="true" class="tech-dots absolute -end-5 -top-5 h-32 w-40"></div>
                        <div aria-hidden="true" class="absolute -inset-3 rounded-[calc(var(--site-radius)+0.75rem)] border border-line"></div>

                        <div class="relative">
                            @if ($showAvatar)
                                @include('sites.partials.avatar', ['class' => 'aspect-[4/3] w-full rounded-site bg-surface shadow-2xl shadow-black/30', 'initialClass' => 'text-8xl'])
                            @else
                                <x-sites.image :uuid="$uuid" :alt="$content['image_alt'] ?? ''" sizes="(min-width: 1152px) 34rem, (min-width: 768px) 50vw, 100vw" loading="eager" :preview="$site->preview" class="aspect-[4/3] w-full rounded-site object-cover shadow-2xl shadow-black/30" />
                            @endif
                        </div>

                        @if ($badge)
                            <div class="absolute start-4 bottom-0 flex max-w-[calc(100%-2rem)] items-center gap-3 rounded-site border border-line bg-surface p-3 pe-5 text-ink shadow-xl shadow-black/20 @3xl:-start-8 @3xl:bottom-8">
                                @if (filled($profile->avatarUrl))
                                    <img src="{{ $profile->avatarUrl }}" alt="" class="size-11 shrink-0 rounded-full object-cover">
                                @else
                                    <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary font-heading text-lg font-bold text-on-primary">{{ $profile->initials() }}</span>
                                @endif
                                <span class="flex min-w-0 flex-col">
                                    <span class="truncate font-heading font-semibold" dir="auto">{{ $profile->name }}</span>
                                    @if (filled($badgeLine))
                                        <span class="truncate text-sm text-muted" dir="auto">{{ $badgeLine }}</span>
                                    @endif
                                </span>
                                <span aria-hidden="true" class="relative ms-1 flex size-2.5 shrink-0">
                                    <span class="absolute inline-flex size-full rounded-full bg-accent opacity-60 motion-safe:animate-ping"></span>
                                    <span class="relative inline-flex size-2.5 rounded-full bg-accent"></span>
                                </span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-sites.section>
