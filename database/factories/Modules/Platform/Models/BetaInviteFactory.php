<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Platform\Models;

use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Services\InviteCodes;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An unused invite code for five sign-ups, with no end date.
 *
 * @extends Factory<BetaInvite>
 */
class BetaInviteFactory extends Factory
{
    /** @var class-string<BetaInvite> */
    protected $model = BetaInvite::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => app(InviteCodes::class)->generate(),
            'max_uses' => 5,
            'expires_at' => null,
            'note' => null,
        ];
    }

    public function singleUse(): static
    {
        return $this->state(['max_uses' => 1]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function exhausted(): static
    {
        return $this->state(fn (array $attributes): array => ['used_count' => $attributes['max_uses'] ?? 1]);
    }
}
