<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\Location;
use App\Support\Localization\Translations;
use App\Support\Phone\PhoneNumber;

/**
 * Creates a location at the end of the list, or updates one (P3-15). The phone is kept in
 * E.164; the hours are kept for every weekday (a closed day has no period), or not at all
 * when the location publishes none.
 */
final class SaveLocation
{
    /**
     * @param  array<string, mixed>  $input  validated SaveLocationRequest data
     */
    public function handle(Location $location, array $input, bool $hasHours): Location
    {
        foreach ($location->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $location->replaceTranslations($field, Translations::filled($values));
        }

        $phone = filled($input['phone'] ?? null) ? trim((string) $input['phone']) : null;

        $location->fill([
            'map_url' => filled($input['map_url'] ?? null) ? trim((string) $input['map_url']) : null,
            'phone' => $phone !== null ? (PhoneNumber::toE164($phone, (string) config('crm.phone_region', 'EG')) ?? $phone) : null,
            'hours' => $hasHours ? $this->hours(is_array($input['hours'] ?? null) ? $input['hours'] : []) : null,
        ]);

        if (! $location->exists) {
            $location->sort_order = Location::nextSortOrder();
        }

        $location->save();

        ProfileUpdated::dispatch($location->workspace_id);

        return $location;
    }

    /**
     * Every weekday with its periods: none when it is closed.
     *
     * @param  array<array-key, mixed>  $days
     * @return array<string, list<array{0: string, 1: string}>>
     */
    private function hours(array $days): array
    {
        $week = [];

        foreach (array_keys(Location::DAYS) as $day) {
            $input = is_array($days[$day] ?? null) ? $days[$day] : [];
            $periods = [];

            if (filter_var($input['open'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                foreach ([['opens', 'closes'], ['opens_2', 'closes_2']] as [$from, $to]) {
                    if (filled($input[$from] ?? null) && filled($input[$to] ?? null)) {
                        $periods[] = [(string) $input[$from], (string) $input[$to]];
                    }
                }
            }

            $week[$day] = $periods;
        }

        return Location::normalizeHours($week) ?? [];
    }
}
