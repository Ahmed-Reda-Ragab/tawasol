{{--
    The fields of a location (P3-15): its name and address per language, a map link and a phone
    number, then the working hours of each weekday (up to two periods a day). Expects $item
    (Location) and $locales. Without JavaScript every day's inputs show; with it, a closed day
    and a location without hours fold away.
--}}
@php
    $week = $item->exists ? $item->weekHours() : null;
    $defaultPeriod = ['09:00', '17:00'];
    $hasHours = (bool) old('has_hours', $item->exists ? $week !== null : true);
    $days = [];

    foreach (array_keys(\App\Modules\Profile\Models\Location::DAYS) as $day) {
        $periods = $week[$day] ?? ($week === null && $day !== 'fri' ? [$defaultPeriod] : []);
        $days[$day] = [
            'open' => (bool) old("hours.{$day}.open", $periods !== []),
            'periods' => $periods,
        ];
    }
@endphp

<x-ui.card :title="__('profile.form.details')" :description="__('profile.form.details_intro', ['language' => $locales[0]->nativeName()])">
    <div class="flex flex-col gap-5">
        <x-form.locale-tabs :locales="$locales">
            @foreach ($locales as $locale)
                <x-form.locale-panel :locale="$locale">
                    <div class="grid gap-5">
                        <x-ui.input
                            name="name[{{ $locale->value }}]"
                            :label="__('profile.locations.fields.name')"
                            :value="$item->getTranslationWithoutFallback('name', $locale->value)"
                            :hint="__('profile.locations.hints.name')"
                            :required="$loop->first"
                            maxlength="120"
                        />
                        <x-ui.textarea
                            name="address[{{ $locale->value }}]"
                            :label="__('profile.locations.fields.address')"
                            :value="$item->getTranslationWithoutFallback('address', $locale->value)"
                            :hint="__('profile.locations.hints.address')"
                            rows="2"
                            maxlength="300"
                        />
                    </div>
                </x-form.locale-panel>
            @endforeach
        </x-form.locale-tabs>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-ui.input name="map_url" type="url" :label="__('profile.locations.fields.map_url')" :value="$item->map_url" :hint="__('profile.locations.hints.map_url')" maxlength="500" placeholder="https://maps.google.com/…" />
            <x-ui.input name="phone" type="tel" inputmode="tel" autocomplete="tel" :label="__('profile.locations.fields.phone')" :value="$item->phone" :hint="__('profile.locations.hints.phone')" maxlength="30" />
        </div>
    </div>
</x-ui.card>

<x-ui.card :title="__('profile.locations.hours_title')" :description="__('profile.locations.hours_intro')">
    <div x-data="{ hasHours: @js($hasHours), open: @js(array_map(static fn (array $day): bool => $day['open'], $days)) }" class="flex flex-col gap-5">
        <div>
            <input type="hidden" name="has_hours" value="0">
            <x-ui.checkbox name="has_hours" :label="__('profile.locations.fields.has_hours')" :hint="__('profile.locations.hints.has_hours')" :checked="$hasHours" x-model="hasHours" />
            <x-ui.error for="has_hours" />
        </div>

        <fieldset x-show="hasHours" class="flex flex-col divide-y divide-stone-200 rounded-lg border border-stone-200">
            <legend class="sr-only">{{ __('profile.locations.hours_title') }}</legend>
            @foreach ($days as $day => $state)
                @php($dayName = __("profile.locations.days.{$day}"))
                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:gap-6">
                    <div class="flex w-40 shrink-0 items-center gap-3 sm:pt-2">
                        <input type="hidden" name="hours[{{ $day }}][open]" value="0">
                        <x-ui.checkbox name="hours[{{ $day }}][open]" :label="$dayName" :checked="$state['open']" x-model="open.{{ $day }}" />
                    </div>

                    <p x-show="! open.{{ $day }}" class="text-sm text-stone-500 sm:pt-2">{{ __('profile.locations.closed') }}</p>

                    <div x-show="open.{{ $day }}" class="grid flex-1 gap-4 sm:grid-cols-2">
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input type="time" dir="ltr" name="hours[{{ $day }}][opens]" :label="__('profile.locations.labels.opens')" :value="$state['periods'][0][0] ?? null" :aria-label="__('profile.locations.fields.opens', ['day' => $dayName])" />
                            <x-ui.input type="time" dir="ltr" name="hours[{{ $day }}][closes]" :label="__('profile.locations.labels.closes')" :value="$state['periods'][0][1] ?? null" :aria-label="__('profile.locations.fields.closes', ['day' => $dayName])" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input type="time" dir="ltr" name="hours[{{ $day }}][opens_2]" :label="__('profile.locations.labels.opens_2')" :value="$state['periods'][1][0] ?? null" :aria-label="__('profile.locations.fields.opens_2', ['day' => $dayName])" />
                            <x-ui.input type="time" dir="ltr" name="hours[{{ $day }}][closes_2]" :label="__('profile.locations.labels.closes_2')" :value="$state['periods'][1][1] ?? null" :aria-label="__('profile.locations.fields.closes_2', ['day' => $dayName])" />
                        </div>
                    </div>
                </div>
            @endforeach
        </fieldset>
    </div>
</x-ui.card>
