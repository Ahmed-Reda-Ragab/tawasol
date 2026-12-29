<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\ChangeAppointmentStatus;
use App\Modules\Crm\Http\Requests\UpdateAppointmentStatusRequest;
use App\Modules\Crm\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The owner declines an appointment request, or marks a confirmed appointment completed,
 * no-show or cancelled (P3-16).
 */
class AppointmentStatusController extends Controller
{
    public function update(UpdateAppointmentStatusRequest $request, Appointment $appointment, ChangeAppointmentStatus $change): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        /** @var User $member */
        $member = $request->user();

        $change->handle($appointment, $request->status(), $member);

        return to_route('appointments.show', $appointment)->with('status', __('appointments.flash.status', ['status' => $request->status()->label()]));
    }
}
