<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Exceptions\Tenancy\WorkspaceMismatch;
use App\Modules\Crm\Actions\CreateLeadFromSubmission;
use App\Modules\Crm\Actions\StoreSubmission;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeResult;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Events\AppointmentRequested;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\Lead;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use App\Support\Tenancy\WorkspaceResolver;
use InvalidArgumentException;
use Throwable;

/**
 * The CRM intake (plan §6.2): the submission is stored first, in a transaction
 * of its own; the contact and lead follow in a second one. A failure there is
 * reported and leaves the submission unprocessed, never lost (Principle 9).
 * LeadCreated goes out once the lead is committed, with AppointmentRequested
 * for an appointment request (P3-16); a listener that fails is reported too,
 * and never hides the lead from the caller. Plan entitlements are never consulted.
 */
final class FormIntake implements Intake
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly StoreSubmission $storeSubmission,
        private readonly CreateLeadFromSubmission $createLead,
    ) {}

    public function record(IntakeSubmission $submission): IntakeResult
    {
        return $this->current->runAs($this->workspaceOf($submission), function () use ($submission): IntakeResult {
            $stored = $this->storeSubmission->handle($submission);

            if ($stored->spam_verdict === SpamVerdict::Spam) {
                return new IntakeResult($stored->id, contactId: null, leadId: null, isSpam: true);
            }

            try {
                $lead = $this->createLead->handle($stored, $submission);
            } catch (Throwable $exception) {
                report($exception);

                return new IntakeResult($stored->id, contactId: null, leadId: null, isSpam: false);
            }

            $this->announce($lead, $stored->form_type);

            return new IntakeResult($stored->id, $lead->contact_id, $lead->id, isSpam: false);
        });
    }

    /**
     * Dispatched outside the lead's transaction: listeners that run at its commit
     * would otherwise throw out of it, after the lead was already saved.
     */
    private function announce(Lead $lead, FormType $formType): void
    {
        try {
            LeadCreated::dispatch($lead->id, $lead->workspace_id, $lead->website_id, $formType->value);
        } catch (Throwable $exception) {
            report($exception);
        }

        $appointmentId = $lead->appointment()->value('id');

        if (is_string($appointmentId)) {
            try {
                AppointmentRequested::dispatch($appointmentId, $lead->id, $lead->workspace_id, $lead->website_id);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * The workspace the submission belongs to. The public endpoint runs with no
     * current workspace; code that has one may only record into it.
     *
     * @throws WorkspaceMismatch when another workspace is current
     * @throws InvalidArgumentException when the workspace does not exist
     */
    private function workspaceOf(IntakeSubmission $submission): WorkspaceContext
    {
        $current = $this->current->get();

        if ($current !== null && $current->id !== $submission->workspaceId) {
            throw new WorkspaceMismatch('Cannot record a submission for a workspace other than the current one.');
        }

        return $current
            ?? $this->workspaces->find($submission->workspaceId)
            ?? throw new InvalidArgumentException("Workspace [{$submission->workspaceId}] does not exist.");
    }
}
