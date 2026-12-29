<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use App\Modules\Notifications\Enums\NotificationEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The alerts table on the notification settings page (P1-18): channels[] lists
 * every channel shown, events[{channel id}][] the events ticked for it. An
 * event left out of a shown channel is turned off.
 */
class UpdateNotificationPreferencesRequest extends FormRequest
{
    /**
     * Authorization is the policy check in NotificationSettingsController, per channel.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'channels' => ['required', 'array', 'max:20'],
            'channels.*' => ['required', 'string', 'distinct', 'max:26'],
            'events' => ['nullable', 'array'],
            'events.*' => ['array'],
            'events.*.*' => ['string', Rule::enum(NotificationEvent::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'events.*.*' => __('notifications.settings.alerts.event'),
        ];
    }

    /**
     * @return list<string>
     */
    public function channelIds(): array
    {
        return array_values(array_map(strval(...), (array) $this->validated('channels')));
    }

    /**
     * The events ticked for the channel.
     *
     * @return list<NotificationEvent>
     */
    public function enabledEvents(string $channelId): array
    {
        $events = $this->validated('events');
        $ticked = is_array($events) && is_array($events[$channelId] ?? null) ? $events[$channelId] : [];

        return array_values(array_map(static fn (mixed $event): NotificationEvent => NotificationEvent::from((string) $event), $ticked));
    }
}
