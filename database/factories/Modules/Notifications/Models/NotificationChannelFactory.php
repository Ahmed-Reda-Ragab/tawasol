<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Notifications\Models;

use App\Models\User;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Models\NotificationChannel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An enabled mail channel that follows its user's account email.
 * Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<NotificationChannel>
 */
class NotificationChannelFactory extends Factory
{
    /** @var class-string<NotificationChannel> */
    protected $model = NotificationChannel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => ChannelType::Mail,
            'address' => null,
            'verified_at' => now(),
            'enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['enabled' => false]);
    }

    /**
     * A connected Telegram private chat.
     */
    public function telegram(?string $chatId = null): static
    {
        return $this->state(fn (): array => [
            'type' => ChannelType::Telegram,
            'address' => $chatId ?? (string) fake()->numberBetween(100000000, 999999999),
            'settings' => ['hide_contact_details' => false, 'chat_name' => fake()->firstName()],
        ]);
    }

    /**
     * Stopped for the given reason, as /stop, a blocked bot or Disconnect leave it.
     */
    public function stopped(DisabledReason $reason = DisabledReason::Stopped): static
    {
        return $this->state(['enabled' => false, 'disabled_reason' => $reason, 'disabled_at' => now()]);
    }
}
