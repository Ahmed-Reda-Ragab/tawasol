{{--
    Tech · Hero, centered: the photo, location, eyebrow, title, subtitle and buttons centred over a
    line grid and soft glows, with the same angled bottom edge as the split hero (mirrored in RTL).
    In the default tone the block is the theme's navy (tech-night); another tone colours it instead.
    The buttons' focus ring is the accent on the navy and the primary in other tones, 3:1 in both.
    Empty title and subtitle fall back to the live profile.
--}}
@php
    $ring = $tone === 'default' ? 'focus-visible:outline-accent' : 'focus-visible:outline-primary';
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $showPhoto = ($content['show_photo'] ?? false) && $site->profile !== null;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="tech-hero relative bg-transparent">
    <div @class(['tech-panel tech-angle relative isolate overflow-hidden bg-page px-6 pt-20 text-ink sm:pt-28', 'tech-night' => $tone === 'default'])>
        @include('sites.themes.tech.partials.backdrop')

        <div class="mx-auto flex max-w-3xl flex-col items-center gap-6 text-center">
            @if ($showPhoto)
                @include('sites.partials.avatar', ['class' => 'size-28 rounded-full bg-surface ring-4 ring-line shadow-xl shadow-black/20', 'initialClass' => 'text-4xl'])
            @endif

            @if (filled($site->profile?->location))
                <p class="inline-flex items-center gap-2 text-sm text-muted">
                    <x-ui.icon name="globe" class="size-4 text-accent" />
                    <span dir="auto">{{ $site->profile->location }}</span>
                </p>
            @endif

            @if (filled($content['eyebrow'] ?? null))
                <p @class(['inline-flex max-w-full items-center gap-2 rounded-full border border-line bg-surface/60 px-3.5 py-1.5 text-sm font-semibold', 'text-accent' => $tone === 'default', 'text-primary-ink' => $tone !== 'default'])>
                    <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-accent"></span>
                    <span dir="auto">{{ $content['eyebrow'] }}</span>
                </p>
            @endif

            @if (filled($title))
                <h1 class="font-heading text-4xl leading-tight font-bold text-balance sm:text-6xl" dir="auto">{{ $title }}</h1>
            @endif

            @if (filled($subtitle))
                <p class="max-w-2xl text-lg leading-relaxed text-pretty text-muted sm:text-xl" dir="auto">{{ $subtitle }}</p>
            @endif

            @if ($hasButton || $hasSecondary || ($cv ?? null))
                <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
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
    </div>
</x-sites.section>
