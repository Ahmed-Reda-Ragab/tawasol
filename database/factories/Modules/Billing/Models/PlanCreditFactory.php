<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Billing\Models;

use App\Modules\Billing\Models\PlanCredit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Days not used yet. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<PlanCredit>
 */
class PlanCreditFactory extends Factory
{
    /** @var class-string<PlanCredit> */
    protected $model = PlanCredit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'days' => 14,
            'source' => 'invite',
            'source_key' => fake()->unique()->uuid(),
        ];
    }
}
