<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Models\Location;
use App\Support\Localization\Translations;
use App\Support\Phone\PhoneNumber;
use Illuminate\Validation\Validator;

/**
 * Add or edit a location (P3-15). The name is required in the main language; the map link
 * must be https; the phone must be a real number (read in the CRM's region when it has no
 * country code).
 *
 * With has_hours on, hours[{day}] holds open (a checkbox), opens and closes, and an optional
 * second period opens_2 and closes_2, all "HH:MM". An open day needs its first period, a
 * period ends after it starts, the second starts once the first has ended, and at least one
 * day is open.
 */
class SaveLocationRequest extends SaveProfileItemRequest
{
    protected function collection(): ProfileCollection
    {
        return ProfileCollection::Locations;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('name', required: [$this->mainLanguage()], rules: ['string', 'max:120']),
            ...Translations::rules('address', required: [], rules: ['string', 'max:300']),
            'map_url' => ['nullable', 'string', 'max:500', 'url:https'],
            'phone' => ['nullable', 'string', 'max:30'],
            'has_hours' => ['nullable', 'boolean'],
            'hours' => ['nullable', 'array'],
            'hours.*.open' => ['nullable', 'boolean'],
            'hours.*.opens' => ['nullable', 'date_format:H:i'],
            'hours.*.closes' => ['nullable', 'date_format:H:i'],
            'hours.*.opens_2' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_2' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            ...Translations::attributes('name', __('profile.locations.fields.name')),
            ...Translations::attributes('address', __('profile.locations.fields.address')),
            'map_url' => __('profile.locations.fields.map_url'),
            'phone' => __('profile.locations.fields.phone'),
            'has_hours' => __('profile.locations.fields.has_hours'),
        ];

        foreach (array_keys(Location::DAYS) as $day) {
            $name = __("profile.locations.days.{$day}");

            foreach (['opens', 'closes', 'opens_2', 'closes_2'] as $field) {
                $attributes["hours.{$day}.{$field}"] = __("profile.locations.fields.{$field}", ['day' => $name]);
            }
        }

        return $attributes;
    }

    /**
     * Whether the location publishes working hours.
     */
    public function hasHours(): bool
    {
        return $this->boolean('has_hours');
    }

    protected function moreChecks(): array
    {
        return [
            function (Validator $validator): void {
                if (filled($this->input('phone')) && ! $validator->errors()->has('phone') && PhoneNumber::toE164((string) $this->input('phone'), (string) config('crm.phone_region', 'EG')) === null) {
                    $validator->errors()->add('phone', __('profile.validation.phone'));
                }
            },
            function (Validator $validator): void {
                if (! $this->hasHours() || $validator->errors()->has('hours*')) {
                    return;
                }

                $openDays = 0;

                foreach (array_keys(Location::DAYS) as $day) {
                    if ($this->boolean("hours.{$day}.open")) {
                        $openDays++;
                        $this->checkDay($validator, $day);
                    }
                }

                if ($openDays === 0) {
                    $validator->errors()->add('has_hours', __('profile.validation.no_open_day'));
                }
            },
        ];
    }

    /**
     * An open day: its first period is required and ends after it starts; a second period is
     * given whole or not at all, and starts once the first has ended.
     */
    private function checkDay(Validator $validator, string $day): void
    {
        $time = fn (string $field): ?string => filled($this->input("hours.{$day}.{$field}")) ? (string) $this->input("hours.{$day}.{$field}") : null;
        [$opens, $closes, $opens2, $closes2] = [$time('opens'), $time('closes'), $time('opens_2'), $time('closes_2')];
        $name = __("profile.locations.days.{$day}");

        if ($opens === null || $closes === null) {
            $validator->errors()->add("hours.{$day}.".($opens === null ? 'opens' : 'closes'), __('profile.validation.period_missing', ['day' => $name]));

            return;
        }

        if ($closes <= $opens) {
            $validator->errors()->add("hours.{$day}.closes", __('profile.validation.period_order', ['day' => $name]));

            return;
        }

        if ($opens2 === null && $closes2 === null) {
            return;
        }

        if ($opens2 === null || $closes2 === null) {
            $validator->errors()->add("hours.{$day}.".($opens2 === null ? 'opens_2' : 'closes_2'), __('profile.validation.second_period_missing', ['day' => $name]));
        } elseif ($opens2 < $closes) {
            $validator->errors()->add("hours.{$day}.opens_2", __('profile.validation.second_period_overlap', ['day' => $name]));
        } elseif ($closes2 <= $opens2) {
            $validator->errors()->add("hours.{$day}.closes_2", __('profile.validation.period_order', ['day' => $name]));
        }
    }
}
