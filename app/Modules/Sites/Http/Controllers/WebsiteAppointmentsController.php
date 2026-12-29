<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\UpdateAppointmentSettings;
use App\Modules\Sites\Exceptions\AppointmentsNotInPlan;
use App\Modules\Sites\Http\Requests\UpdateWebsiteAppointmentsRequest;
use App\Modules\Sites\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A website's appointment requests (P3-16), turned on or off on the website page, with
 * whether the website handles health information (alerts then carry only the name and the
 * requested time).
 */
class WebsiteAppointmentsController extends Controller
{
    public function update(UpdateWebsiteAppointmentsRequest $request, Website $website, UpdateAppointmentSettings $update): RedirectResponse
    {
        Gate::authorize('update', $website);

        $settings = $request->settings();

        try {
            $added = $update->handle($website, $settings);
        } catch (AppointmentsNotInPlan) {
            return to_route('websites.show', $website)->with('error', __('websites.appointments.not_in_plan'));
        }

        $message = match (true) {
            $added => 'websites.status_messages.appointments_added',
            ! $settings->enabled => 'websites.status_messages.appointments_off',
            default => 'websites.status_messages.appointments_saved',
        };

        return to_route('websites.show', $website)->with('status', __($message));
    }
}
