<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The "created" entry of a new lead's timeline, written by the system.
 * Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<CrmActivity>
 */
class CrmActivityFactory extends Factory
{
    /** @var class-string<CrmActivity> */
    protected $model = CrmActivity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'contact_id' => fn (array $attributes): string => Lead::query()->findOrFail($attributes['lead_id'])->contact_id,
            'type' => ActivityType::Created,
            'payload' => null,
            'actor_id' => null,
            'occurred_at' => now(),
        ];
    }
}
