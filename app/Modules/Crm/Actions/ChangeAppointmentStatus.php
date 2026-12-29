<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\CrmActivity;
use Illuminate\Support\Facades\DB;

/**
 * The owner declines a request, or marks a confirmed appointment completed, no-show or
 * cancelled (P3-16), with an activity on the lead's timeline. The caller has checked that
 * the move is allowed (AppointmentStatus::next()). The same status again changes nothing.
 */
final class ChangeAppointmentStatus
{
    public function handle(Appointment $appointment, AppointmentStatus $to, User $actor): void
    {
        $from = $appointment->status;

        if ($from === $to) {
            return;
        }

        DB::transaction(function () use ($appointment, $from, $to, $actor): void {
            $appointment->update(['status' => $to, 'status_changed_at' => now()]);

            CrmActivity::query()->create([
                'lead_id' => $appointment->lead_id,
                'contact_id' => $appointment->contact_id,
                'type' => ActivityType::Appointment,
                'payload' => ['action' => 'status', 'from' => $from->value, 'to' => $to->value],
                'actor_id' => $actor->id,
                'occurred_at' => now(),
            ]);
        });
    }
}
