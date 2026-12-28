<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Notifications\Models;

use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The new-lead alert turned off for a channel. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<NotificationPreference>
 */
class NotificationPreferenceFactory extends Factory
{
    /** @var class-string<NotificationPreference> */
    protected $model = NotificationPreference::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel_id' => NotificationChannel::factory(),
            'event' => NotificationEvent::LeadCreated,
            'enabled' => false,
        ];
    }
}
