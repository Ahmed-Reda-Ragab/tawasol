{{-- Executive · Hero. Serif name beside a framed portrait; the eyebrow and second button show when filled. --}}
@php
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $showPhoto = ($content['show_photo'] ?? false) && $site->profile !== null;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-20 sm:py-28">
    <div @class(['mx-auto grid max-w-6xl items-center gap-16', 'lg:grid-cols-12' => $showPhoto])>
        <div @class(['flex flex-col gap-7', 'lg:col-span-7' => $showPhoto, 'mx-auto max-w-3xl items-center text-center' => ! $showPhoto])>
            @if (filled($site->profile?->location))
                <p class="flex items-center gap-3 text-sm font-semibold text-accent-ink">
                    <span class="h-px w-10 bg-accent"></span>
                    {{ $site->profile->location }}
                </p>
            @endif

            @if (filled($content['eyebrow'] ?? null))
                <p class="text-sm font-semibold text-muted" dir="auto">{{ $content['eyebrow'] }}</p>
            @endif

            @if (filled($title))
                <h1 class="font-heading text-5xl leading-tight font-bold text-balance text-primary sm:text-6xl">{{ $title }}</h1>
            @endif

            @if (filled($subtitle))
                <p class="max-w-xl text-xl leading-relaxed text-pretty text-muted">{{ $subtitle }}</p>
            @endif

            @if ($hasButton || $hasSecondary || ($cv ?? null))
                <div class="flex flex-wrap gap-4">
                    @if ($hasButton)
                        <a href="#contact" class="site-button inline-flex w-fit items-center gap-3 rounded-site bg-primary px-8 py-4 text-sm font-semibold text-on-primary shadow-sm transition hover:bg-primary/90">
                            {{ $content['button_label'] }}
                            <span class="h-px w-6 bg-accent"></span>
                        </a>
                    @endif
                    @if ($hasSecondary)
                        <x-sites.link :href="$content['secondary_url']" dir="auto" class="site-button-secondary inline-flex w-fit items-center rounded-site border border-primary px-8 py-4 text-sm font-semibold text-primary-ink transition hover:bg-primary/5">{{ $content['secondary_label'] }}</x-sites.link>
                    @endif
                    <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex w-fit items-center gap-2 rounded-site border border-primary px-8 py-4 text-sm font-semibold text-primary-ink transition hover:bg-primary/5" />
                </div>
            @endif
        </div>

        @if ($showPhoto)
            <div class="relative mx-auto w-[calc(100%-1rem)] max-w-sm lg:col-span-5">
                <div aria-hidden="true" class="absolute inset-0 translate-x-4 translate-y-4 border border-accent rtl:-translate-x-4"></div>
                @include('sites.partials.avatar', ['class' => 'relative aspect-[4/5] w-full bg-surface shadow-xl shadow-primary/10', 'initialClass' => 'text-8xl'])
            </div>
        @endif
    </div>
</x-sites.section>
