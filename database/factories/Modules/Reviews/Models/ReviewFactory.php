<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Reviews\Models;

use App\Modules\Crm\Models\Lead;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An invitation the client has not answered. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /** @var class-string<Review> */
    protected $model = Review::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => Website::factory(),
            'lead_id' => Lead::factory(),
            'token_hash' => hash('sha256', fake()->unique()->uuid()),
            'locale' => 'ar',
            'requests_count' => 1,
            'expires_at' => now()->addDays(30),
        ];
    }

    public function submitted(int $rating = 5): static
    {
        return $this->state([
            'rating' => $rating,
            'body' => fake()->sentence(),
            'display_name' => fake()->name(),
            'submitted_at' => now(),
        ]);
    }

    public function published(int $rating = 5): static
    {
        return $this->submitted($rating)->state(['published_at' => now(), 'decided_at' => now()]);
    }
}
