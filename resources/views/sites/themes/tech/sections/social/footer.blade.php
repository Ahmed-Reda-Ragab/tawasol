{{--
    Tech · Social links and footer. The Tech layout places the first one at the bottom of its column
    footer, so it is a <section> (never a <footer> inside the footer): the title and note beside the
    profile's links, then the copyright. In the default tone it is the theme's navy (tech-night) like
    the footer around it; another tone colours it instead. Links come live from the profile.
--}}
@php
    $links = $site->profile->socialLinks ?? [];
    $showTitle = filled($content['title'] ?? null) && ($links !== [] || $site->preview);
@endphp

<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="bg-transparent">
    <div @class(['bg-page text-ink', 'tech-night' => $tone === 'default'])>
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-6 py-10">
            @if ($showTitle || filled($content['note'] ?? null) || $links !== [] || $site->preview)
                <div class="flex flex-col gap-6 border-t border-line pt-10 md:flex-row md:items-center md:justify-between">
                    @if ($showTitle || filled($content['note'] ?? null))
                        <div class="flex flex-col gap-2">
                            @if ($showTitle)
                                <h2 class="font-heading text-xl font-bold" dir="auto">{{ $content['title'] }}</h2>
                            @endif
                            @if (filled($content['note'] ?? null))
                                <p class="text-muted" dir="auto">{{ $content['note'] }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($links !== [])
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($links as $link)
                                <li>
                                    <a href="{{ $link->url }}" rel="me noopener noreferrer" target="_blank" class="inline-flex items-center gap-2 rounded-site border border-line bg-surface px-4 py-2 text-sm font-medium transition hover:border-accent hover:text-accent">
                                        {{ $link->label }}
                                        <x-ui.icon name="arrow-end" class="size-3.5 -rotate-45 rtl:rotate-45" />
                                        <span class="sr-only">{{ __('site.new_tab', [], $site->locale->value) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @elseif ($site->preview)
                        <p class="rounded-site border border-dashed border-line p-4 text-sm text-muted">{{ __('site.preview.no_links', [], $site->locale->value) }}</p>
                    @endif
                </div>
            @endif

            @if (filled($site->profile?->name))
                <p class="border-t border-line pt-6 text-sm text-muted">{{ __('site.footer.rights', ['year' => now()->year, 'name' => $site->profile->name], $site->locale->value) }}</p>
            @endif
        </div>
    </div>
</x-sites.section>
