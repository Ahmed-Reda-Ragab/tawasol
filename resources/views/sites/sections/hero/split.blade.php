{{--
    Shared · Hero, split: the text on the start side and the image on the end side, so it
    mirrors in RTL. Styled with the theme tokens only; columns follow the space the section
    gets (container queries), so it also fits a narrow theme column.

    Empty title and subtitle fall back to the live profile. Without an image the owner's
    preview shows where to upload one; a public page shows the profile photo instead when
    "show profile photo" is on, else the text alone.
--}}
@php
    $title = filled($content['title'] ?? null) ? $content['title'] : $site->profile?->name;
    $subtitle = filled($content['subtitle'] ?? null) ? $content['subtitle'] : $site->profile?->headline;
    $uuid = $content['image'] ?? null;
    $hasImage = is_string($uuid) && $uuid !== '' && app(\App\Modules\Sites\Services\ImageSet::class)->find($uuid) !== null;
    $showAvatar = ! $hasImage && ! $site->preview && ($content['show_photo'] ?? false) && filled($site->profile?->avatarUrl);
    $hasMedia = $hasImage || $site->preview || $showAvatar;
    $hasButton = filled($content['button_label'] ?? null);
    $hasSecondary = filled($content['secondary_label'] ?? null) && filled($content['secondary_url'] ?? null);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
    <div class="@container mx-auto max-w-6xl">
        <div @class(['grid items-center gap-10', '@3xl:grid-cols-2 @3xl:gap-14' => $hasMedia, 'max-w-3xl' => ! $hasMedia])>
            <div class="flex flex-col items-start gap-6">
                @if (filled($content['eyebrow'] ?? null))
                    <p class="inline-flex items-center gap-3 text-sm font-semibold text-accent-ink">
                        <span aria-hidden="true" class="h-px w-8 bg-accent"></span>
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

            @if ($hasMedia)
                <div class="w-full">
                    @if ($showAvatar)
                        @include('sites.partials.avatar', ['class' => 'mx-auto aspect-[4/5] w-full max-w-md rounded-site bg-surface', 'initialClass' => 'text-8xl'])
                    @else
                        <x-sites.image :uuid="$uuid" :alt="$content['image_alt'] ?? ''" sizes="(min-width: 1152px) 36rem, (min-width: 768px) 50vw, 100vw" loading="eager" :preview="$site->preview" class="aspect-[4/3] w-full rounded-site object-cover" />
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-sites.section>
