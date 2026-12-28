{{--
    Shared · Stats, band: a full-width strip of big numbers on the surface colour. Styled with the theme tokens only.
    $stats comes from StatsSection::viewData(), each number already formatted for the page language;
    it is printed in a <bdi> so "120+" reads the same in RTL. Without numbers, the section is
    left out except in the preview.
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
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="border-y border-line bg-surface px-6 py-12 sm:py-16">
        <div class="@container mx-auto flex max-w-6xl flex-col gap-8">
            @if (filled($content['title'] ?? null))
                <h2 class="text-center font-heading text-xl font-semibold text-muted" dir="auto">{{ $content['title'] }}</h2>
            @endif

            @if ($stats === [])
                <p class="rounded-site border border-dashed border-line p-4 text-center text-muted">{{ __('site.preview.no_items', [], $site->locale->value) }}</p>
            @else
                <dl class="grid gap-x-6 gap-y-10 {{ $columns }}">
                    @foreach ($stats as $stat)
                        <div class="flex flex-col items-center gap-2 text-center">
                            <dt class="order-2 text-sm leading-snug text-muted" dir="auto">{{ $stat['label'] }}</dt>
                            <dd class="order-1 font-heading text-4xl leading-none font-bold text-primary tabular-nums @3xl:text-5xl"><bdi>{{ $stat['prefix'] }}{{ $stat['number'] }}{{ $stat['suffix'] }}</bdi></dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </x-sites.section>
@endif
