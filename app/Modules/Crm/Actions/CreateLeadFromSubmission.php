<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\DTOs\IntakeAppointment;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\TextInput;
use Illuminate\Support\Facades\DB;

/**
 * Turns a stored submission into a lead, in one transaction (plan §6.2): finds
 * or creates the contact, creates a new lead (leads are not deduplicated in v0),
 * writes its "created" activity and marks the submission processed. The intake
 * announces the lead (LeadCreated) once this has committed.
 *
 * An appointment request (P3-16) makes a lead with origin appointment and its
 * appointments row (status requested) in the same transaction. The visitor's note
 * goes to the appointment only, encrypted, never to the lead's plain message.
 */
final class CreateLeadFromSubmission
{
    private const int MAX_MESSAGE_LENGTH = 10000;

    public function __construct(private readonly FindOrCreateContact $contacts) {}

    public function handle(FormSubmission $submission, IntakeSubmission $input): Lead
    {
        return DB::transaction(function () use ($submission, $input): Lead {
            $contact = $this->contacts->handle($input);
            $origin = $input->appointment !== null ? LeadOrigin::Appointment : LeadOrigin::Form;

            $lead = Lead::query()->create([
                'contact_id' => $contact->id,
                'website_id' => $submission->website_id,
                'origin' => $origin,
                'form_type' => $submission->form_type,
                'status' => LeadStatus::New,
                'service_id' => $submission->service_id,
                'submission_id' => $submission->id,
                'message' => TextInput::clip($input->message, self::MAX_MESSAGE_LENGTH),
            ]);

            CrmActivity::query()->create([
                'lead_id' => $lead->id,
                'contact_id' => $contact->id,
                'type' => ActivityType::Created,
                'payload' => ['origin' => $origin->value, 'form_type' => $submission->form_type->value],
                'occurred_at' => now(),
            ]);

            if ($input->appointment !== null) {
                $this->createAppointment($lead, $input->appointment, $input->locale);
            }

            $submission->update(['contact_id' => $contact->id, 'lead_id' => $lead->id, 'processed_at' => now()]);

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
