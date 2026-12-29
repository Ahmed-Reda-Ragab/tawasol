<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\ProposeAppointmentTime;
use App\Modules\Crm\Http\Requests\ProposeAppointmentTimeRequest;
use App\Modules\Crm\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The owner proposes another time for an appointment request (P3-16). With WhatsApp
 * chosen, the page then offers the pre-filled chat to open.
 */
class AppointmentProposalController extends Controller
{
    public function store(ProposeAppointmentTimeRequest $request, Appointment $appointment, ProposeAppointmentTime $propose): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        /** @var User $member */
        $member = $request->user();

        $link = $propose->handle($appointment, $request->start(), $request->notify(), $member);

        return to_route('appointments.show', $appointment)
            ->with('status', __('appointments.flash.proposed_'.$request->notify()))
            ->with('whatsapp', $link);
    }
}
