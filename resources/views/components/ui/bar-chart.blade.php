{{--
    A small bar chart of one count per day (or any ordered steps), in plain CSS: no chart library.

    <x-ui.bar-chart
        :bars="[['label' => '27 Dec', 'value' => 12, 'detail' => 'Visits: 12'], …]"
        :label="__('insights.chart.label')"
        :summary="__('insights.chart.summary', […])"
    />

    One series, so no legend. Screen readers get the label and the summary as one image; the
    bars and their hover tips are for sighted users. Put the same numbers in a table next to it
    (see websites/partials/insights) for anyone who needs every value.
--}}
@props([
    'bars',
    'label',
    'summary' => null,
])

@php($max = max(1, ...array_map(static fn (array $bar): int => (int) $bar['value'], $bars ?: [['value' => 0]])))

<figure {{ $attributes->class('flex flex-col gap-2') }}>
    <div
        role="img"
        aria-label="{{ filled($summary) ? $label.'. '.$summary : $label }}"
        class="relative flex h-28 items-end gap-0.5 border-b border-stone-300 pt-4"
    >
        <span class="absolute top-0 start-0 text-xs leading-none text-stone-400">{{ $max }}</span>
        <span class="absolute inset-x-0 top-3 border-t border-dashed border-stone-200"></span>

        @foreach ($bars as $bar)
            @php($height = $bar['value'] > 0 ? max(4, (int) round($bar['value'] / $max * 100)) : 0)
            <div class="group relative flex h-full min-w-0 flex-1 items-end">
                <div
                    @class([
                        'w-full rounded-t-[4px] transition-colors',
                        'bg-brand-500 group-hover:bg-brand-700' => $height > 0,
                        'h-px bg-stone-300' => $height === 0,
                    ])
                    @if ($height > 0) style="height: {{ $height }}%" @endif
                ></div>
                <span class="pointer-events-none invisible absolute bottom-full start-1/2 z-10 mb-1 -translate-x-1/2 rounded-md bg-stone-900 px-2 py-1 text-xs whitespace-nowrap text-white shadow-sm group-hover:visible rtl:translate-x-1/2">
                    {{ $bar['label'] }}: {{ $bar['detail'] }}
                </span>
            </div>
        @endforeach
    </div>

    @if (count($bars) > 1)
        <div aria-hidden="true" class="flex justify-between gap-4 text-xs text-stone-500">
            <span>{{ $bars[0]['label'] }}</span>
            <span>{{ $bars[array_key_last($bars)]['label'] }}</span>
        </div>
    @endif
</figure>
