{{--
    Shared · About, image: the image on the start side and the text beside it, so it mirrors
    in RTL. Styled with the theme tokens only; columns follow the space the section gets.

    An empty body shows the live profile bio; with neither, the section is left out except in
    the preview. Without an image the owner's preview shows where to upload one; a public page
    shows the profile photo instead, else the text alone.
--}}
@php
    $body = $content['body'] ?? null;
    $bio = $site->profile?->bio;
    $uuid = $content['image'] ?? null;
    $hasImage = is_string($uuid) && $uuid !== '' && app(\App\Modules\Sites\Services\ImageSet::class)->find($uuid) !== null;
    $showAvatar = ! $hasImage && ! $site->preview && filled($site->profile?->avatarUrl);
    $hasMedia = $hasImage || $site->preview || $showAvatar;
@endphp

@if (filled($body) || filled($bio) || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="@container mx-auto max-w-6xl">
            <div @class(['grid items-center gap-10', '@3xl:grid-cols-[2fr_3fr] @3xl:gap-16' => $hasMedia, 'max-w-3xl' => ! $hasMedia])>
                @if ($hasMedia)
                    <div class="w-full">
                        @if ($showAvatar)
                            @include('sites.partials.avatar', ['class' => 'mx-auto aspect-[4/5] w-full max-w-md rounded-site bg-surface', 'initialClass' => 'text-8xl'])
                        @else
                            <x-sites.image :uuid="$uuid" :alt="$content['image_alt'] ?? ''" sizes="(min-width: 1152px) 28rem, (min-width: 768px) 40vw, 100vw" :preview="$site->preview" class="mx-auto aspect-[4/5] w-full max-w-md rounded-site object-cover" />
                        @endif
                    </div>
                @endif

                <div class="flex flex-col gap-6">
                    @if (filled($content['title'] ?? null))
                        <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl" dir="auto">
                            {{ $content['title'] }}
                            <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                        </h2>
                    @endif

                    @if (filled($body))
                        <x-sites.rich-text :html="$body" class="text-lg text-ink" />
                    @elseif (filled($bio))
                        <p class="text-lg leading-relaxed whitespace-pre-line" dir="auto">{{ $bio }}</p>
                    @else
                        <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_about', [], $site->locale->value) }}</p>
                    @endif

                    @include('sites.partials.checklist', ['items' => $checklist ?? [], 'listClass' => 'grid gap-3 @xl:grid-cols-2'])

                    @if ((filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null)) || ($cv ?? null))
                        <div class="flex flex-wrap items-center gap-3">
                            @if (filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null))
                                <x-sites.link :href="$content['button_url']" dir="auto" class="site-button inline-flex items-center rounded-site bg-primary px-7 py-3 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $content['button_label'] }}</x-sites.link>
                            @endif
                            <x-sites.cv-button :cv="$cv ?? null" class="site-button-secondary inline-flex items-center gap-2 rounded-site border border-line bg-surface px-7 py-3 text-sm font-semibold text-ink transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </x-sites.section>
@endif
