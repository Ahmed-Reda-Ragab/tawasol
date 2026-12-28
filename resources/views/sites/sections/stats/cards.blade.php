{{--
    Shared · Stats, cards: each number on its own card with its label. Styled with the theme tokens only.
    $stats comes from StatsSection::viewData(), each number already formatted for the page language;
    it is printed in a <bdi> so "120+" reads the same in RTL. Without numbers, the section is
    left out except in the preview.
--}}
@php
    $columns = count($stats) === 4 ? '@md:grid-cols-2 @4xl:grid-cols-4' : '@md:grid-cols-2 @4xl:grid-cols-3';
@endphp

@if ($stats !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="@container mx-auto flex max-w-6xl flex-col gap-10">
            @if (filled($content['title'] ?? null))
                <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl" dir="auto">
                    {{ $content['title'] }}
                    <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                </h2>
            @endif

            @if ($stats === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $site->locale->value) }}</p>
            @else
                <dl class="grid grid-cols-1 gap-5 {{ $columns }}">
                    @foreach ($stats as $stat)
                        <div class="flex flex-col gap-3 rounded-site border border-line border-t-4 border-t-accent bg-surface p-6">
                            <dt class="order-2 leading-snug text-muted" dir="auto">{{ $stat['label'] }}</dt>
                            <dd class="order-1 font-heading text-4xl leading-none font-bold text-primary tabular-nums"><bdi>{{ $stat['prefix'] }}{{ $stat['number'] }}{{ $stat['suffix'] }}</bdi></dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </x-sites.section>
@endif
