<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use App\Modules\Notifications\Enums\NotificationEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The alerts table on the notification settings page (P1-18, P3-10): channels[]
 * lists every channel shown, events_shown[] every event shown, events[{channel
 * id}][] the events ticked for a channel. A shown event left out of a shown
 * channel is turned off. A form without events_shown is the first one, which
 * showed lead.created only.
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
            'events_shown' => ['nullable', 'array', 'max:20'],
            'events_shown.*' => ['string', 'distinct', Rule::enum(NotificationEvent::class)],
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
     * The events the form showed.
     *
     * @return list<NotificationEvent>
     */
    public function shownEvents(): array
    {
        $shown = $this->validated('events_shown');

        if (! is_array($shown)) {
            return [NotificationEvent::LeadCreated];
        }

        return array_values(array_map(static fn (mixed $event): NotificationEvent => NotificationEvent::from((string) $event), $shown));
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
