{{--
    Shared · Hero, cover: the image fills the section behind the text, under an overlay of
    the theme's text colour, and the text takes the page colour, so the pair stays readable
    in every tone. Styled with the theme tokens only.

    Empty title and subtitle fall back to the live profile. Without an image the overlay is
    solid; the owner's preview also shows where to upload one.
--}}
@php
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $uuid = $content['image'] ?? null;
    $hasImage = is_string($uuid) && $uuid !== '' && app(\App\Modules\Sites\Services\ImageSet::class)->find($uuid) !== null;
    $showPhoto = ($content['show_photo'] ?? false) && $site->profile !== null;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="relative isolate overflow-hidden px-6 py-24 sm:py-36">
    @if ($hasImage)
        <x-sites.image :uuid="$uuid" :alt="$content['image_alt'] ?? ''" sizes="100vw" loading="eager" class="absolute inset-0 -z-20 size-full object-cover" />
    @endif
    <div aria-hidden="true" @class(['absolute inset-0 -z-10', 'bg-ink/65' => $hasImage, 'bg-ink' => ! $hasImage])></div>

    <div class="mx-auto flex max-w-3xl flex-col items-center gap-6 text-center text-page">
        @if ($showPhoto)
            @include('sites.partials.avatar', ['class' => 'size-24 rounded-full bg-surface ring-4 ring-page/30', 'initialClass' => 'text-3xl'])
        @endif

        @if (filled($content['eyebrow'] ?? null))
            <p class="text-sm font-semibold text-page/80" dir="auto">{{ $content['eyebrow'] }}</p>
        @endif

        @if (filled($title))
            <h1 class="font-heading text-4xl leading-tight font-bold text-balance sm:text-6xl" dir="auto">{{ $title }}</h1>
        @endif

        @if (filled($subtitle))
            <p class="max-w-2xl text-lg leading-relaxed text-pretty text-page/85 sm:text-xl" dir="auto">{{ $subtitle }}</p>
        @endif

        @if ($hasButton || $hasSecondary || ($cv ?? null))
            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                @if ($hasButton)
                    <a href="#contact" class="site-button inline-flex items-center gap-2 rounded-site bg-primary px-7 py-3 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-page">
                        {{ $content['button_label'] }}
                        <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                    </a>
                @endif
                @if ($hasSecondary)
                    <x-sites.link :href="$content['secondary_url']" dir="auto" class="site-button-secondary inline-flex items-center rounded-site border border-page/50 px-7 py-3 text-sm font-semibold text-page transition hover:bg-page/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-page">{{ $content['secondary_label'] }}</x-sites.link>
                @endif
                <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-site border border-page/50 px-7 py-3 text-sm font-semibold text-page transition hover:bg-page/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-page" />
            </div>
        @endif

        @if (! $hasImage && $site->preview)
            <x-sites.image :uuid="$uuid" :preview="true" class="mt-4 w-full max-w-sm" />
        @endif
    </div>
</x-sites.section>
