<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Platform\Models;

use App\Modules\Platform\Enums\FeedbackCategory;
use App\Modules\Platform\Models\Feedback;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An idea sent from the dashboard. Make it inside a workspace (enterWorkspace, runAs).
 *
 * @extends Factory<Feedback>
 */
class FeedbackFactory extends Factory
{
    /** @var class-string<Feedback> */
    protected $model = Feedback::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'category' => FeedbackCategory::Idea,
            'message' => fake()->sentence(),
            'url' => 'http://localhost/dashboard',
            'locale' => 'en',
        ];
    }
}
