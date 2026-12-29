<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Contracts\AppointmentReader;
use App\Modules\Crm\DTOs\AppointmentSummary;
use App\Modules\Crm\Models\Appointment;
use Carbon\CarbonImmutable;

/**
 * Builds the summary from the appointment, its contact (even one since deleted) and the
 * submission of its lead. A sensitive appointment leaves its note, service and answers out.
 */
final class EloquentAppointmentReader implements AppointmentReader
{
    /** The answer keys an alert never repeats: the note travels on its own. */
    private const array PRIVATE_ANSWERS = ['notes'];

    public function summary(string $appointmentId): ?AppointmentSummary
    {
        $appointment = Appointment::query()->with(['contact', 'lead.submission'])->find($appointmentId);

        if ($appointment === null) {
            return null;
        }

        $contact = $appointment->contact;
        $submission = $appointment->lead->submission;
        $answers = $appointment->sensitive || $submission === null ? [] : array_values(array_filter(
            $submission->answers,
            static fn (array $answer): bool => ! in_array($answer['key'], self::PRIVATE_ANSWERS, true),
        ));

        return new AppointmentSummary(
            id: $appointment->id,
            leadId: $appointment->lead_id,
            status: $appointment->status->value,
            contactName: $contact->name,
            email: $contact->email,
            phone: $contact->phone,
            phoneE164: $contact->phone_e164,
            serviceId: $appointment->sensitive ? null : $appointment->service_id,
            preferredDate: $appointment->preferred_date->toDateString(),
            timePreference: $appointment->time_preference,
            preferredTime: $appointment->preferred_time,
            notes: $appointment->sensitive ? null : $appointment->notes,
            sensitive: $appointment->sensitive,
            answers: $answers,
            websiteId: $appointment->website_id,
            createdAt: CarbonImmutable::instance($appointment->created_at ?? now()),
            locale: $appointment->locale ?? $contact->locale,
        );
    }
}
