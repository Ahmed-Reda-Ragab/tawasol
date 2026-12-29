{{--
    A location's working hours (P3-15). Every row carries the ISO weekdays it covers
    (data-iso-days); resources/js/site/hours.js marks today's row in the visitor's browser,
    reading the day in the website's time zone, so a cached page never marks the wrong day.
    Without JavaScript no row is marked.

    $location (LocationCard), $timezone, $locale (code), $compact: consecutive days with the
    same hours share one row ("Saturday – Thursday").
--}}
@php
    $rows = [];

    foreach ($location->hours as $day) {
        $last = array_key_last($rows);

        if (($compact ?? false) && $last !== null && $rows[$last]['text'] === $day->text) {
            $rows[$last]['days'][] = $day;

            continue;
        }

        $rows[] = ['text' => $day->text, 'closed' => $day->isClosed(), 'days' => [$day]];
    }
@endphp

<div x-data="siteOpeningHours(@js($timezone))" data-timezone="{{ $timezone }}" class="flex flex-col gap-2">
    <h4 class="flex items-center gap-2 text-sm font-semibold">
        <x-ui.icon name="clock" class="size-4 shrink-0 text-primary" />
        {{ __('site.locations.hours', [], $locale) }}
    </h4>
    <dl class="flex flex-col text-sm">
        @foreach ($rows as $row)
            @php
                $first = $row['days'][0];
                $lastDay = $row['days'][array_key_last($row['days'])];
            @endphp
            <div
                data-iso-days="{{ implode(',', array_map(static fn ($day): int => $day->isoDay, $row['days'])) }}"
                class="group flex items-baseline justify-between gap-4 rounded-site px-2 py-1.5 data-today:bg-primary/10 data-today:font-semibold"
            >
                <dt class="flex items-center gap-2">
                    <span>{{ $first === $lastDay ? $first->name : __('site.locations.day_range', ['from' => $first->name, 'to' => $lastDay->name], $locale) }}</span>
                    <span class="hidden rounded-full bg-primary px-2 py-0.5 text-xs font-semibold text-on-primary group-data-today:inline-flex">{{ __('site.locations.today', [], $locale) }}</span>
                </dt>
                <dd @class(['text-end tabular-nums', 'text-muted' => $row['closed']])>{{ $row['text'] }}</dd>
            </div>
        @endforeach
    </dl>
</div>
