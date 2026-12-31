<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\DTOs\IntakeAppointment;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\PackageSnapshot;
use App\Modules\Crm\Services\TextInput;
use Illuminate\Support\Facades\DB;

/**
 * Turns what reached the intake into a lead, in one transaction (plan §6.2): finds or
 * creates the contact, creates a new lead (leads are not deduplicated), writes its
 * "created" activity and marks the submission processed. A manual lead (P3-06) has no
 * submission and names the member who added it; a submission moved out of the spam
 * folder (P3-08) names the member who released it. The intake announces the lead
 * (LeadCreated) once this has committed.
 *
 * An appointment request (P3-16) makes a lead with origin appointment and its
 * appointments row (status requested) in the same transaction. The visitor's note
 * goes to the appointment only, encrypted, never to the lead's plain message.
 */
final class CreateLeadFromSubmission
{
    private const int MAX_MESSAGE_LENGTH = 10000;

    public function __construct(private readonly FindOrCreateContact $contacts, private readonly PackageSnapshot $package) {}

    /**
     * @param  int|null  $releasedBy  the member who said the held submission is not spam
     */
    public function handle(?FormSubmission $submission, IntakeSubmission $input, ?int $releasedBy = null): Lead
    {
        return DB::transaction(function () use ($submission, $input, $releasedBy): Lead {
            $contact = $this->contacts->handle($input);
            $origin = $input->appointment !== null ? LeadOrigin::Appointment : LeadOrigin::from($input->origin);
            $formType = $submission->form_type->value ?? $input->formType;

            $lead = Lead::query()->create([
                'contact_id' => $contact->id,
                'website_id' => $submission->website_id ?? $input->websiteId,
                'origin' => $origin,
                'source' => $submission->source ?? LeadSource::of($input),
                'form_type' => $formType,
                'status' => LeadStatus::New,
                'service_id' => $submission !== null ? $submission->service_id : $input->serviceId,
                'package' => $submission !== null ? $submission->package : $this->package->of($input),
                'submission_id' => $submission?->id,
                'message' => TextInput::clip($input->message, self::MAX_MESSAGE_LENGTH),
            ]);

            CrmActivity::query()->create([
                'lead_id' => $lead->id,
                'contact_id' => $contact->id,
                'type' => ActivityType::Created,
                'payload' => array_filter([
                    'origin' => $origin->value,
                    'form_type' => $formType,
                    'released' => $releasedBy !== null ? true : null,
                ], static fn (string|bool|null $item): bool => $item !== null),
                'actor_id' => $releasedBy ?? ($origin === LeadOrigin::Manual ? $input->actorId : null),
                'occurred_at' => now(),
            ]);

            if ($input->appointment !== null) {
                $this->createAppointment($lead, $input->appointment, $input->locale);
            }

            $submission?->update(['contact_id' => $contact->id, 'lead_id' => $lead->id, 'processed_at' => now()]);

            return $lead;
        });
    }

    private function createAppointment(Lead $lead, IntakeAppointment $request, string $locale): void
    {
        Appointment::query()->create([
            'lead_id' => $lead->id,
            'contact_id' => $lead->contact_id,
            'website_id' => $lead->website_id,
            'service_id' => $lead->service_id,
            'status' => AppointmentStatus::Requested,
            'preferred_date' => $request->preferredDate,
            'time_preference' => $request->timePreference,
            'preferred_time' => $request->preferredTime,
            'notes' => TextInput::clip($request->notes, self::MAX_MESSAGE_LENGTH),
            'sensitive' => $request->sensitive,
            'locale' => TextInput::clip($locale, 5),
            'timezone' => $request->timezone,
        ]);
    }
}
