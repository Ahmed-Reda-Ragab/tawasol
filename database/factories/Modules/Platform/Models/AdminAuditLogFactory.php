<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Platform\Models;

use App\Models\User;
use App\Modules\Platform\Models\AdminAuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A website suspension by a staff member.
 *
 * @extends Factory<AdminAuditLog>
 */
class AdminAuditLogFactory extends Factory
{
    /** @var class-string<AdminAuditLog> */
    protected $model = AdminAuditLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => User::factory()->staff(),
            'action' => 'website.suspended',
            'subject_type' => 'website',
            'subject_id' => (string) Str::ulid(),
            'reason' => fake()->sentence(),
            'meta' => null,
        ];
    }
}
