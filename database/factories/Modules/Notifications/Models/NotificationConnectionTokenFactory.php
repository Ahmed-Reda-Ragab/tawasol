<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Notifications\Models;

use App\Models\User;
use App\Modules\Notifications\Models\NotificationConnectionToken;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A fresh, unused connection token. Its plain value is unknown unless you give
 * one with forToken(). Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<NotificationConnectionToken>
 */
class NotificationConnectionTokenFactory extends Factory
{
    /** @var class-string<NotificationConnectionToken> */
    protected $model = NotificationConnectionToken::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token_hash' => NotificationConnectionToken::hash(Str::random(43)),
            'expires_at' => now()->addMinutes(NotificationConnectionToken::TTL_MINUTES),
            'consumed_at' => null,
        ];
    }

    public function forToken(string $token): static
    {
        return $this->state(['token_hash' => NotificationConnectionToken::hash($token)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function consumed(): static
    {
        return $this->state(['consumed_at' => now()->subMinute()]);
    }
}
