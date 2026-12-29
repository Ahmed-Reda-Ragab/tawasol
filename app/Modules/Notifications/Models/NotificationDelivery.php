<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Notifications\Models\NotificationDeliveryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One alert to one channel (plan §8.5): created when the event arrives, then
 * sent by the SendDelivery job. The unique idempotency key stops a repeated
 * event or a retry from sending twice.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $channel_id
 * @property NotificationEvent $event
 * @property string $subject_id what the event is about, e.g. the lead id
 * @property string $idempotency_key "{event}:{subject id}:{channel id}", then ":{occurrence}" for an event that can happen again
 * @property DeliveryStatus $status
 * @property int $attempts
 * @property string|null $provider_message_id Telegram's message_id or the mail Message-ID, once sent
 * @property string|null $last_error shortened, without visitor data
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read NotificationChannel $channel
 */
#[Fillable(['channel_id', 'event', 'subject_id', 'idempotency_key', 'status', 'attempts', 'provider_message_id', 'last_error', 'sent_at'])]
class NotificationDelivery extends Model
{
    /** @use HasFactory<NotificationDeliveryFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
        'attempts' => 0,
    ];

    /**
     * The key that makes a delivery unique: one per event, subject and channel, and
     * per occurrence for an event that can happen again (a follow-up's time).
     */
    public static function idempotencyKey(NotificationEvent $event, string $subjectId, string $channelId, ?string $occurrence = null): string
    {
        return "{$event->value}:{$subjectId}:{$channelId}".($occurrence !== null ? ":{$occurrence}" : '');
    }

    /**
     * @return BelongsTo<NotificationChannel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(NotificationChannel::class, 'channel_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => NotificationEvent::class,
            'status' => DeliveryStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
