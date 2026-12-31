<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Lead;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * Adds a lead by hand (P3-06) through the Intake contract like every other lead
 * (Principle 11), with origin manual: the contact is matched by email or phone, or
 * created; no submission is stored and nobody is alerted. Then the first note is
 * written and the status set, each on the timeline under the member's name.
 */
final readonly class CreateManualLead
{
    public function __construct(
        private Intake $intake,
        private CurrentWorkspace $current,
        private AddNote $addNote,
        private ChangeLeadStatus $changeStatus,
    ) {}

    public function handle(User $member, string $name, ?string $phone, ?string $email, ?string $serviceId, ?string $note, LeadStatus $status, LeadSource $source = LeadSource::Manual): Lead
    {
        $result = $this->intake->record(new IntakeSubmission(
            workspaceId: $this->current->id(),
            websiteId: null,
            formType: null,
            locale: '',
            pageId: null,
            sectionId: null,
            serviceId: $serviceId,
            answers: [],
            name: $name,
            email: $email,
            phone: $phone,
            message: null,
            origin: IntakeSubmission::ORIGIN_MANUAL,
            actorId: (int) $member->getKey(),
            source: $source->value,
        ));

        $lead = Lead::query()->findOrFail($result->leadId);

        if ($note !== null) {
            $this->addNote->handle($lead, $member, $note);
        }

        $this->changeStatus->handle($lead, $status, $member);

        return $lead;
    }
}
