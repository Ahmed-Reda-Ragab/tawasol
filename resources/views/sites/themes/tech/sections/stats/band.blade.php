{{--
    Tech · Stats, band: a bold full-width band of big numbers between thin dividers, over a dot grid
    and a glow. In the default tone the band is the theme's navy (tech-night); another tone colours it
    instead. $stats comes from StatsSection::viewData(), each number formatted for the page language and
    printed in a <bdi>, so "120+" reads the same in RTL. Without numbers, the section is left out except in the preview.
--}}
@php
    $columns = match (count($stats)) {
        0, 1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        4 => 'grid-cols-2 @3xl:grid-cols-4',
        default => 'grid-cols-2 @3xl:grid-cols-3',
    };
@endphp

@if ($stats !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="bg-transparent">
        <div @class(['relative isolate overflow-hidden bg-page px-6 py-16 text-ink sm:py-20', 'tech-night' => $tone === 'default'])>
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="tech-dots absolute -top-6 -start-6 h-40 w-56 opacity-50"></div>
                <div class="absolute -end-20 -bottom-32 size-96 rounded-full bg-primary/25 blur-3xl"></div>
            </div>

            <div class="@container mx-auto flex max-w-6xl flex-col gap-10">
                @if (filled($content['title'] ?? null))
                    <h2 class="flex flex-col items-center gap-3 text-center font-heading text-2xl font-bold text-balance sm:text-3xl" dir="auto">
                        {{ $content['title'] }}
                        <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                    </h2>
                @endif

                @if ($stats === [])
                    <p class="rounded-site border border-dashed border-line p-4 text-center text-muted">{{ __('site.preview.no_items', [], $site->locale->value) }}</p>
                @else
                    <dl class="grid gap-y-10 {{ $columns }}">
                        @foreach ($stats as $stat)
                            <div class="flex flex-col items-center gap-3 border-line px-4 text-center @3xl:not-first:border-s">
                                <dt class="order-2 text-sm leading-snug text-muted" dir="auto">{{ $stat['label'] }}</dt>
                                <dd class="order-1 flex flex-col items-center gap-4 font-heading text-5xl leading-none font-bold tracking-tight tabular-nums after:h-0.5 after:w-8 after:rounded-full after:bg-accent @3xl:text-6xl"><bdi>{{ $stat['prefix'] }}{{ $stat['number'] }}{{ $stat['suffix'] }}</bdi></dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
