{{-- Modern · Hero. Big type over gradient glows, with the photo in a glowing frame; the eyebrow and second button show when filled. --}}
@php
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $showPhoto = ($content['show_photo'] ?? false) && $site->profile !== null;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="relative px-6 pt-20 pb-24 sm:pt-28 sm:pb-32">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
        <div class="absolute -top-24 start-[10%] size-[28rem] rounded-full bg-primary/30 blur-3xl"></div>
        <div class="absolute top-32 end-[5%] size-[22rem] rounded-full bg-accent/20 blur-3xl"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgb(255_255_255/0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.04)_1px,transparent_1px)] bg-[size:56px_56px] [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"></div>
    </div>

    <div @class(['mx-auto grid max-w-6xl items-center gap-14', 'lg:grid-cols-[1.4fr_1fr]' => $showPhoto])>
        <div @class(['flex flex-col gap-7', 'items-center text-center' => ! $showPhoto])>
            @if (filled($site->profile?->location))
                <p class="inline-flex w-fit items-center gap-2 rounded-full border border-line bg-surface/60 px-4 py-1.5 text-sm text-muted">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-accent opacity-60 motion-reduce:hidden"></span><span class="relative inline-flex size-2 rounded-full bg-accent"></span></span>
                    {{ $site->profile->location }}
                </p>
            @endif

            @if (filled($content['eyebrow'] ?? null))
                <p class="font-heading text-sm font-semibold text-accent-ink" dir="auto">{{ $content['eyebrow'] }}</p>
            @endif

            @if (filled($title))
                <h1 class="font-heading text-5xl leading-[1.1] font-bold text-balance sm:text-7xl">{{ $title }}</h1>
            @endif

            @if (filled($subtitle))
                <p class="max-w-2xl bg-linear-to-r rtl:bg-linear-to-l from-ink to-muted bg-clip-text text-xl leading-relaxed text-pretty text-transparent sm:text-2xl">{{ $subtitle }}</p>
            @endif

            @if ($hasButton || $hasSecondary || ($cv ?? null))
                <div class="flex flex-wrap gap-3">
                    @if ($hasButton)
                        <a href="#contact" class="group inline-flex items-center gap-2 rounded-full bg-linear-to-r rtl:bg-linear-to-l from-primary to-accent px-7 py-3.5 font-semibold text-on-primary shadow-lg shadow-primary/25 transition hover:shadow-primary/40">
                            {{ $content['button_label'] }}
                            <svg class="size-4 transition group-hover:translate-x-0.5 rtl:-scale-x-100 rtl:group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </a>
                    @endif
                    @if ($hasSecondary)
                        <x-sites.link :href="$content['secondary_url']" dir="auto" class="site-button-secondary inline-flex items-center rounded-full border border-line bg-surface/60 px-7 py-3.5 font-semibold text-ink backdrop-blur transition hover:border-primary/60">{{ $content['secondary_label'] }}</x-sites.link>
                    @endif
                    <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-full border border-line bg-surface/60 px-7 py-3.5 font-semibold text-ink backdrop-blur transition hover:border-primary/60" />
                </div>
            @endif
        </div>

        @if ($showPhoto)
            <div class="relative mx-auto w-full max-w-sm">
                <div aria-hidden="true" class="absolute -inset-3 rounded-[2.5rem] bg-linear-to-br from-primary via-primary/40 to-accent opacity-70 blur-xl"></div>
                <div class="relative rounded-[2rem] bg-linear-to-br from-primary to-accent p-[2px]">
                    @include('sites.partials.avatar', ['class' => 'aspect-[4/5] w-full rounded-[calc(2rem-2px)] bg-surface', 'initialClass' => 'text-8xl'])
                </div>
            </div>
        @endif
    </div>
</x-sites.section>
