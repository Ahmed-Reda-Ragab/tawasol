<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Crm\Actions\ConfirmAppointment;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Http\Requests\ConfirmAppointmentRequest;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Services\ContactLinks;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Appointment requests (P3-16, plan §7.3): the requests waiting for an answer, the
 * upcoming confirmed appointments and the recent closed ones; and one appointment with
 * what the visitor asked, the contact, and the owner's decisions (confirm, propose another
 * time, decline, completed, no-show, cancelled).
 */
class AppointmentController extends Controller
{
    /** How long after its start a confirmed appointment still counts as upcoming. */
    private const int UPCOMING_GRACE_HOURS = 2;

    private const int PAST_LIMIT = 30;

    public function index(WebsiteDirectory $websites): View
    {
        Gate::authorize('viewAny', Appointment::class);

        $graceStart = now()->subHours(self::UPCOMING_GRACE_HOURS);

        $requests = Appointment::query()->with('contact')
            ->where('status', AppointmentStatus::Requested)
            ->orderBy('preferred_date')
            ->orderBy('created_at')
            ->get();

        $upcoming = Appointment::query()->with('contact')
            ->where('status', AppointmentStatus::Confirmed)
            ->where('starts_at', '>=', $graceStart)
            ->orderBy('starts_at')
            ->get();

        $past = Appointment::query()->with('contact')
            ->where(static fn (Builder $query): Builder => $query
                ->whereIn('status', [AppointmentStatus::Declined, AppointmentStatus::Completed, AppointmentStatus::NoShow, AppointmentStatus::Cancelled])
                ->orWhere(static fn (Builder $confirmed): Builder => $confirmed->where('status', AppointmentStatus::Confirmed)->where('starts_at', '<', $graceStart)))
            ->latest('updated_at')
            ->limit(self::PAST_LIMIT)
            ->get();

        return view('appointments.index', [
            'requests' => $requests,
            'upcoming' => $upcoming,
            'past' => $past,
            'websiteNames' => $websites->names(array_values(array_unique(array_filter([
                ...$requests->pluck('website_id')->all(),
                ...$upcoming->pluck('website_id')->all(),
                ...$past->pluck('website_id')->all(),
            ], is_string(...))))),
        ]);
    }

    public function show(Appointment $appointment, WebsiteDirectory $websites): View
    {
        Gate::authorize('view', $appointment);

        $appointment->load(['contact', 'lead']);
        $contact = $appointment->contact;
        $visitorLocale = Locale::tryFrom((string) $appointment->locale) ?? Locale::current();
        $format = new LocalizedFormatter(Locale::current(), $appointment->timezone ?? LocalizedFormatter::DEFAULT_TIMEZONE);
        $suggested = $appointment->localStart() ?? $appointment->localProposal();

        return view('appointments.show', [
            'appointment' => $appointment,
            'contact' => $contact,
            'format' => $format,
            'websiteName' => $appointment->website_id !== null ? ($websites->names([$appointment->website_id])[$appointment->website_id] ?? null) : null,
            'links' => [
                'call' => ContactLinks::call($contact->phone_e164, $contact->phone),
                'whatsapp' => ContactLinks::whatsapp($contact->phone_e164, $contact->name, $visitorLocale->value),
                'email' => ContactLinks::email($contact->email),
            ],
            'canEmail' => ContactLinks::email($contact->email) !== null,
            'canWhatsapp' => ContactLinks::whatsappText($contact->phone_e164, '') !== null,
            'defaults' => [
                'date' => $suggested?->toDateString() ?? $appointment->preferred_date->toDateString(),
                'time' => $suggested?->format('H:i') ?? $appointment->preferred_time ?? match ($appointment->time_preference) {
                    'afternoon' => '13:00',
                    'evening' => '18:00',
                    default => '10:00',
                },
                'duration' => $appointment->duration_minutes ?? Appointment::DEFAULT_DURATION,
            ],
            'durations' => ConfirmAppointmentRequest::DURATIONS,
            'notifyChoices' => [ConfirmAppointment::NOTIFY_EMAIL, ConfirmAppointment::NOTIFY_WHATSAPP, ConfirmAppointment::NOTIFY_NONE],
            'canConfirm' => in_array($appointment->status, [AppointmentStatus::Requested, AppointmentStatus::Confirmed], true),
            'canPropose' => $appointment->status === AppointmentStatus::Requested,
            'nextStatuses' => $appointment->status->next(),
            'whatsappLink' => session('whatsapp'),
        ]);
    }
}
