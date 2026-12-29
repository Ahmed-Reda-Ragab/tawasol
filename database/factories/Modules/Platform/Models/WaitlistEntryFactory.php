<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Platform\Models;

use App\Modules\Platform\Models\WaitlistEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Someone waiting in Arabic.
 *
 * @extends Factory<WaitlistEntry>
 */
class WaitlistEntryFactory extends Factory
{
    /** @var class-string<WaitlistEntry> */
    protected $model = WaitlistEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'profession' => fake()->jobTitle(),
            'locale' => 'ar',
        ];
    }
}
