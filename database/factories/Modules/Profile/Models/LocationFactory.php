<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Profile\Models;

use App\Modules\Profile\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bilingual clinic in Maadi with a map link and a phone number, open Saturday to Thursday
 * (a morning shift, and an evening one on Sunday) and closed on Friday. Create it inside a
 * workspace (enterWorkspace()).
 *
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /** @var class-string<Location> */
    protected $model = Location::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => 'عيادة المعادي', 'en' => 'Maadi clinic'],
            'address' => ['ar' => '١٢ شارع ٩، المعادي، القاهرة', 'en' => '12 Road 9, Maadi, Cairo'],
            'map_url' => 'https://maps.google.com/?q=Maadi+Cairo',
            'phone' => '+201012345678',
            'hours' => [
                'sat' => [['10:00', '14:00']],
                'sun' => [['10:00', '14:00'], ['17:00', '21:00']],
                'mon' => [['10:00', '14:00']],
                'tue' => [['10:00', '14:00']],
                'wed' => [['10:00', '14:00']],
                'thu' => [['10:00', '14:00']],
                'fri' => [],
            ],
            'sort_order' => 0,
        ];
    }

    /**
     * Publishing no working hours.
     */
    public function withoutHours(): static
    {
        return $this->state(['hours' => null]);
    }

    /**
     * Open only on the given days (sat, sun…), from 9 to 5.
     *
     * @param  list<string>  $days
     */
    public function openOn(array $days): static
    {
        return $this->state(['hours' => collect(array_keys(Location::DAYS))
            ->mapWithKeys(fn (string $day): array => [$day => in_array($day, $days, true) ? [['09:00', '17:00']] : []])
            ->all()]);
    }

    /**
     * Written in one language only.
     */
    public function onlyIn(string $locale): static
    {
        return $this->state(fn (array $attributes): array => collect(['name', 'address'])
            ->mapWithKeys(fn (string $field): array => [$field => [$locale => $attributes[$field][$locale]]])
            ->all());
    }
}
