<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Services\AppointmentMessages;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The owner confirms an appointment request with a final date and time (P3-16), or moves
 * a confirmed one: status confirmed, the start stored in UTC with its length, and a
 * "confirmed" activity on the lead's timeline. The visitor is told by email, with a
 * calendar file (queued once the change is committed), or through a pre-filled WhatsApp
 * chat the owner opens, or not at all.
 */
final class ConfirmAppointment
{
    public const string NOTIFY_EMAIL = 'email';

    public const string NOTIFY_WHATSAPP = 'whatsapp';

    public const string NOTIFY_NONE = 'none';

    public function __construct(private readonly AppointmentMessages $messages) {}

    /**
     * The wa.me link to open when the visitor is told by WhatsApp, else null.
     *
     * @param  CarbonImmutable  $start  in the appointment's time zone
     * @param  string  $notify  NOTIFY_EMAIL, NOTIFY_WHATSAPP or NOTIFY_NONE
     */
    public function handle(Appointment $appointment, CarbonImmutable $start, int $durationMinutes, string $notify, User $actor): ?string
    {
        return DB::transaction(function () use ($appointment, $start, $durationMinutes, $notify, $actor): ?string {
            $from = $appointment->status;

            $appointment->update([
                'status' => AppointmentStatus::Confirmed,
                'starts_at' => $start->utc(),
                'duration_minutes' => $durationMinutes,
                'proposed_at' => null,
                'status_changed_at' => now(),
            ]);

            $link = $notify === self::NOTIFY_WHATSAPP ? $this->messages->whatsappLink($appointment, AppointmentMessages::CONFIRMED, $start) : null;
            $mail = $notify === self::NOTIFY_EMAIL ? $this->messages->mail($appointment, AppointmentMessages::CONFIRMED, $start) : null;

            CrmActivity::query()->create([
                'lead_id' => $appointment->lead_id,
                'contact_id' => $appointment->contact_id,
                'type' => ActivityType::Appointment,
                'payload' => [
                    'action' => 'confirmed',
                    'from' => $from->value,
                    'to' => AppointmentStatus::Confirmed->value,
                    'starts_at' => $start->utc()->toIso8601String(),
                    'duration_minutes' => $durationMinutes,
                    'timezone' => $appointment->timezone,
                    'notified' => $mail !== null ? self::NOTIFY_EMAIL : ($link !== null ? self::NOTIFY_WHATSAPP : self::NOTIFY_NONE),
                ],
                'actor_id' => $actor->id,
                'occurred_at' => now(),
            ]);

            if ($mail !== null) {
                DB::afterCommit(static fn () => Mail::to((string) $appointment->contact->email)->queue($mail));
            }

            return $link;
        });
    }
}
