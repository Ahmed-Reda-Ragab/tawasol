{{--
    "Visits and leads this week" on a website's page (P3-11), with its visits over the last
    30 days as a bar chart and, under "Show the numbers", the same days as a table.
    $week: visits, visitors and leads; $days: date, visits and leads per day (WebsiteInsights).
--}}
@php
    $format = \App\Support\Localization\LocalizedFormatter::current();
    $language = \App\Enums\Locale::current()->value;
    $totalVisits = array_sum(array_column($days, 'visits'));
    $bars = array_map(static fn (array $day): array => [
        'label' => $day['date']->locale($language)->isoFormat('D MMM'),
        'value' => $day['visits'],
        'detail' => __('insights.chart.detail', ['visits' => $format->number($day['visits']), 'leads' => $format->number($day['leads'])]),
    ], $days);
@endphp

<x-ui.card id="insights" :title="__('insights.website.title')" :description="__('insights.website.description')">
    <div class="flex flex-col gap-5">
        <dl class="grid grid-cols-3 gap-3">
            @foreach (['visits', 'visitors', 'leads'] as $measure)
                <div class="flex flex-col gap-1 rounded-lg bg-stone-50 px-3 py-2">
                    <dt class="text-xs text-stone-500">{{ __('insights.week.'.$measure) }}</dt>
                    <dd class="text-xl font-semibold text-stone-900 tabular-nums">{{ $format->number($week[$measure]) }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="flex flex-col gap-2">
            <h3 class="text-sm font-medium text-stone-700">{{ __('insights.chart.title') }}</h3>
            <x-ui.bar-chart
                :bars="$bars"
                :label="__('insights.chart.title')"
                :summary="__('insights.chart.summary', ['visits' => $format->number($totalVisits), 'leads' => $format->number(array_sum(array_column($days, 'leads')))])"
            />
        </div>

        <details class="group text-sm">
            <summary class="cursor-pointer font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600">{{ __('insights.chart.table') }}</summary>
            <div class="mt-3">
                <x-ui.table :caption="__('insights.chart.title')">
                    <x-slot:head>
                        <x-ui.table.th>{{ __('insights.chart.day') }}</x-ui.table.th>
                        <x-ui.table.th class="text-end">{{ __('insights.week.visits') }}</x-ui.table.th>
                        <x-ui.table.th class="text-end">{{ __('insights.week.leads') }}</x-ui.table.th>
                    </x-slot:head>
                    @foreach (array_reverse($days) as $day)
                        <tr>
                            <x-ui.table.td class="whitespace-nowrap">{{ $day['date']->locale($language)->isoFormat('dddd D MMMM') }}</x-ui.table.td>
                            <x-ui.table.td class="text-end tabular-nums">{{ $format->number($day['visits']) }}</x-ui.table.td>
                            <x-ui.table.td class="text-end tabular-nums">{{ $format->number($day['leads']) }}</x-ui.table.td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>
        </details>

        <p class="text-xs text-stone-500">
            {{ $isLive ? __('insights.website.how') : __('insights.website.offline') }}
        </p>
    </div>
</x-ui.card>
