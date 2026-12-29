<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Analytics\Models;

use App\Modules\Analytics\Models\SiteDailyStat;
use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Today's Arabic home page of a new website: 10 visits from 6 visitors.
 * Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<SiteDailyStat>
 */
class SiteDailyStatFactory extends Factory
{
    /** @var class-string<SiteDailyStat> */
    protected $model = SiteDailyStat::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => Website::factory(),
            'date' => now()->toDateString(),
            'page_key' => 'home',
            'locale' => 'ar',
            'visits' => 10,
            'unique_visitors' => 6,
        ];
    }

    /**
     * The day this many days before today.
     */
    public function daysAgo(int $days): static
    {
        return $this->state(['date' => now()->subDays($days)->toDateString()]);
    }
}
