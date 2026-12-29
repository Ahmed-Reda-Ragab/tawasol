<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\ConfirmAppointment;
use App\Modules\Crm\Http\Requests\ConfirmAppointmentRequest;
use App\Modules\Crm\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The owner confirms an appointment with its final date, time and length (P3-16). With
 * WhatsApp chosen, the page then offers the pre-filled chat to open.
 */
class AppointmentConfirmationController extends Controller
{
    public function store(ConfirmAppointmentRequest $request, Appointment $appointment, ConfirmAppointment $confirm): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        /** @var User $member */
        $member = $request->user();

        $link = $confirm->handle($appointment, $request->start(), $request->duration(), $request->notify(), $member);

        return to_route('appointments.show', $appointment)
            ->with('status', __('appointments.flash.confirmed_'.$request->notify()))
            ->with('whatsapp', $link);
    }
}
