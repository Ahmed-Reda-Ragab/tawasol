<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadStatus;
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
 */
final class CreateLeadFromSubmission
{
    private const int MAX_MESSAGE_LENGTH = 10000;

    public function __construct(private readonly FindOrCreateContact $contacts) {}

    public function handle(FormSubmission $submission, IntakeSubmission $input): Lead
    {
        return DB::transaction(function () use ($submission, $input): Lead {
            $contact = $this->contacts->handle($input);

            $lead = Lead::query()->create([
                'contact_id' => $contact->id,
                'website_id' => $submission->website_id,
                'origin' => LeadOrigin::Form,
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
                'payload' => ['origin' => LeadOrigin::Form->value, 'form_type' => $submission->form_type->value],
                'occurred_at' => now(),
            ]);

            $submission->update(['contact_id' => $contact->id, 'lead_id' => $lead->id, 'processed_at' => now()]);

            return $lead;
        });
    }
}
