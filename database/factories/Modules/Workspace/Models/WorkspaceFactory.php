<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Workspace\Models;

use App\Models\User;
use App\Modules\Workspace\Enums\WorkspaceRole;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A workspace with its owner as a member, the way registration creates one.
 *
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /** @var class-string<Workspace> */
    protected $model = Workspace::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'name' => fake()->company(),
            'default_locale' => 'ar',
            'timezone' => 'Africa/Cairo',
            'country' => 'EG',
            'currency' => 'EGP',
        ];
    }

    /**
     * Created through the private beta (P2-16).
     */
    public function beta(): static
    {
        return $this->state(fn (array $attributes): array => ['beta_joined_at' => now()]);
    }

    public function configure(): static
    {
        return $this->afterCreating(static function (Workspace $workspace): void {
            $workspace->members()->firstOrCreate(
                ['user_id' => $workspace->owner_id],
                ['role' => WorkspaceRole::Owner],
            );
        });
    }
}
