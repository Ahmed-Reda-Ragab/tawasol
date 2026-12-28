<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Notifications\Models;

use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A pending new-lead alert. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<NotificationDelivery>
 */
class NotificationDeliveryFactory extends Factory
{
    /** @var class-string<NotificationDelivery> */
    protected $model = NotificationDelivery::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel_id' => NotificationChannel::factory(),
            'event' => NotificationEvent::LeadCreated,
            'subject_id' => (string) Str::ulid(),
            'idempotency_key' => fn (array $attributes): string => NotificationDelivery::idempotencyKey(
                $attributes['event'],
                $attributes['subject_id'],
                $attributes['channel_id'],
            ),
            'status' => DeliveryStatus::Pending,
        ];
    }

    public function failed(): static
    {
        return $this->state(['status' => DeliveryStatus::Failed, 'attempts' => 4, 'last_error' => 'RuntimeException: Connection refused']);
    }
}
