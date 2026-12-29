<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Services\AppointmentMessages;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The owner proposes another time for an appointment request (P3-16). The request stays
 * requested with the proposal kept (proposed_at, UTC), and a "proposed" activity goes on
 * the lead's timeline. The visitor is asked by email (queued once committed), through a
 * pre-filled WhatsApp chat, or not at all; the owner confirms once they agree.
 */
final class ProposeAppointmentTime
{
    public function __construct(private readonly AppointmentMessages $messages) {}

    /**
     * The wa.me link to open when the visitor is asked by WhatsApp, else null.
     *
     * @param  CarbonImmutable  $time  in the appointment's time zone
     * @param  string  $notify  ConfirmAppointment::NOTIFY_EMAIL, NOTIFY_WHATSAPP or NOTIFY_NONE
     */
    public function handle(Appointment $appointment, CarbonImmutable $time, string $notify, User $actor): ?string
    {
        return DB::transaction(function () use ($appointment, $time, $notify, $actor): ?string {
            $appointment->update(['proposed_at' => $time->utc()]);

            $link = $notify === ConfirmAppointment::NOTIFY_WHATSAPP ? $this->messages->whatsappLink($appointment, AppointmentMessages::PROPOSED, $time) : null;
            $mail = $notify === ConfirmAppointment::NOTIFY_EMAIL ? $this->messages->mail($appointment, AppointmentMessages::PROPOSED, $time) : null;

            CrmActivity::query()->create([
                'lead_id' => $appointment->lead_id,
                'contact_id' => $appointment->contact_id,
                'type' => ActivityType::Appointment,
                'payload' => [
                    'action' => 'proposed',
                    'from' => $appointment->status->value,
                    'to' => $appointment->status->value,
                    'starts_at' => $time->utc()->toIso8601String(),
                    'timezone' => $appointment->timezone,
                    'notified' => $mail !== null ? ConfirmAppointment::NOTIFY_EMAIL : ($link !== null ? ConfirmAppointment::NOTIFY_WHATSAPP : ConfirmAppointment::NOTIFY_NONE),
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
