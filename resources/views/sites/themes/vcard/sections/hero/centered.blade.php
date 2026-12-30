{{-- vCard · Hero. The profile card at the top of the side column; the eyebrow and second button show when filled. --}}
@php
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $showPhoto = ($content['show_photo'] ?? false) && $site->profile !== null;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="overflow-hidden rounded-site bg-surface text-center shadow-xl shadow-ink/10">
    <div class="h-24 bg-linear-to-br from-primary/15 to-accent/15"></div>

    <div @class(['flex flex-col items-center gap-3 px-6 pb-7', '-mt-14' => $showPhoto, '-mt-10' => ! $showPhoto])>
        @if ($showPhoto)
            @include('sites.partials.avatar', ['class' => 'size-28 rounded-full bg-surface ring-4 ring-surface shadow-lg', 'initialClass' => 'text-4xl'])
        @endif

        @if (filled($content['eyebrow'] ?? null))
            <p class="mt-2 text-xs font-bold text-primary-ink" dir="auto">{{ $content['eyebrow'] }}</p>
        @endif

        @if (filled($title))
            <h1 class="mt-2 font-heading text-2xl font-extrabold">{{ $title }}</h1>
        @endif

        @if (filled($subtitle))
            <p class="leading-relaxed text-muted">{{ $subtitle }}</p>
        @endif

        @if (filled($site->profile?->location))
            <p class="inline-flex items-center gap-1.5 rounded-full bg-page px-3 py-1 text-xs font-medium text-muted">
                <svg class="size-3.5 text-accent" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                {{ $site->profile->location }}
            </p>
        @endif

        @if ($hasButton || $hasSecondary || ($cv ?? null))
            <div class="mt-3 flex w-full flex-col gap-2">
                @if ($hasButton)
                    <a href="#contact" class="site-button w-full rounded-full bg-primary px-6 py-3 text-sm font-bold text-on-primary shadow-md shadow-primary/30 transition hover:opacity-90">{{ $content['button_label'] }}</a>
                @endif
                @if ($hasSecondary)
                    <x-sites.link :href="$content['secondary_url']" dir="auto" class="site-button-secondary w-full rounded-full border border-line px-6 py-3 text-sm font-bold transition hover:border-primary hover:text-primary-ink">{{ $content['secondary_label'] }}</x-sites.link>
                @endif
                <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 justify-center w-full rounded-full border border-line px-6 py-3 text-sm font-bold transition hover:border-primary hover:text-primary-ink" />
            </div>
        @endif
    </div>
</x-sites.section>
