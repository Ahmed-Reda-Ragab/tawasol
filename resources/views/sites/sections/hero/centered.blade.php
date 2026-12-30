{{--
    Shared · Hero, for every theme without its own (plan §5.6). Styled with the theme tokens only.
    Empty title and subtitle fall back to the live profile. The eyebrow and the second
    button show when the owner fills them.
--}}
@php
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $showPhoto = ($content['show_photo'] ?? false) && $site->profile !== null;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 pt-20 pb-24 sm:pt-28 sm:pb-32">
    <div class="mx-auto flex max-w-3xl flex-col items-center gap-6 text-center">
        @if ($showPhoto)
            @include('sites.partials.avatar', ['class' => 'size-28 rounded-full bg-surface ring-4 ring-surface shadow-sm', 'initialClass' => 'text-4xl'])
        @endif

        @if (filled($site->profile?->location))
            <p class="inline-flex items-center gap-2 rounded-site border border-line bg-surface px-3 py-1 text-sm text-muted">
                <span aria-hidden="true" class="size-1.5 rounded-full bg-accent"></span>
                {{ $site->profile->location }}
            </p>
        @endif

        @if (filled($content['eyebrow'] ?? null))
            <p class="text-sm font-semibold text-accent-ink" dir="auto">{{ $content['eyebrow'] }}</p>
        @endif

        @if (filled($title))
            <h1 class="font-heading text-4xl leading-tight font-bold text-balance sm:text-6xl">{{ $title }}</h1>
        @endif

        @if (filled($subtitle))
            <p class="max-w-2xl text-lg leading-relaxed text-pretty text-muted sm:text-xl">{{ $subtitle }}</p>
        @endif

        @if ($hasButton || $hasSecondary || ($cv ?? null))
            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                @if ($hasButton)
                    <a href="#contact" class="site-button inline-flex items-center gap-2 rounded-site bg-primary px-7 py-3 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        {{ $content['button_label'] }}
                        <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    </a>
                @endif
                @if ($hasSecondary)
                    <x-sites.link :href="$content['secondary_url']" dir="auto" class="site-button-secondary inline-flex items-center rounded-site border border-line bg-surface px-7 py-3 text-sm font-semibold text-ink transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $content['secondary_label'] }}</x-sites.link>
                @endif
                <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-site border border-line bg-surface px-7 py-3 text-sm font-semibold text-ink transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" />
            </div>
        @endif
    </div>
</x-sites.section>
