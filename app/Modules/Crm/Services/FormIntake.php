<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Exceptions\Tenancy\WorkspaceMismatch;
use App\Models\User;
use App\Modules\Crm\Actions\CreateLeadFromSubmission;
use App\Modules\Crm\Actions\StoreSubmission;
use App\Modules\Crm\Actions\StoreSubmissionFiles;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeResult;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Events\AppointmentRequested;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * The CRM intake (plan §6.2): the submission is stored first, in a transaction
 * of its own; the contact and lead follow in a second one. A failure there is
 * reported and leaves the submission unprocessed, never lost (Principle 9).
 * LeadCreated goes out once the lead is committed, with AppointmentRequested
 * for an appointment request (P3-16); a listener that fails is reported too,
 * and never hides the lead from the caller. Plan entitlements are never consulted.
 *
 * Before storing a website submission, SpamScreen may hold it as spam (blocked email
 * or IP, too many links). A held submission waits in the spam folder until a member
 * releases it (release()), which makes its lead and announces it then (P3-08).
 *
 * The files sent with a form (S27) are kept right after the submission, before its lead is
 * announced; a file that cannot be kept never stops the rest (StoreSubmissionFiles).
 *
 * A manual lead (P3-06) stores no submission and skips the spam checks; it is not
 * announced, so the member who added it is not alerted about their own lead. An error
 * there reaches the member, who is still on the page.
 */
final class FormIntake implements Intake
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly StoreSubmission $storeSubmission,
        private readonly StoreSubmissionFiles $storeFiles,
        private readonly CreateLeadFromSubmission $createLead,
        private readonly SpamScreen $spamScreen,
    ) {}

    public function record(IntakeSubmission $submission): IntakeResult
    {
        return $this->current->runAs($this->workspaceOf($submission), function () use ($submission): IntakeResult {
            if ($submission->isManual()) {
                $lead = $this->createLead->handle(null, $submission);

                return new IntakeResult(null, $lead->contact_id, $lead->id, isSpam: false);
            }

            $ipHash = SubmissionIpHash::normalize($submission->ipHash);
            [$verdict, $reason] = $this->spamScreen->verdict($submission, $ipHash);
            $stored = $this->storeSubmission->handle($submission, $verdict, $reason, $ipHash);
            $this->storeFiles->handle($stored, $submission->files);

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
     * "Not spam" (P3-08): turns a held submission of the current workspace into its
     * lead, finding or creating the contact from the answers, and announces it like any
     * new lead. The submission is claimed first, so pressing twice, or two members at
     * once, makes one lead; null when it was already released or is not held.
     */
    public function release(FormSubmission $submission, User $member): ?Lead
    {
        $lead = DB::transaction(function () use ($submission, $member): ?Lead {
            $claimed = FormSubmission::query()
                ->whereKey($submission->id)
                ->where('spam_verdict', SpamVerdict::Spam)
                ->whereNull('lead_id')
                ->update(['spam_verdict' => SpamVerdict::Clean, 'processed_at' => null]);

            if ($claimed !== 1) {
                return null;
            }

            $submission->refresh();

            return $this->createLead->handle($submission, $this->inputFrom($submission), releasedBy: (int) $member->getKey());
        });

        if ($lead !== null) {
            $this->announce($lead, $submission->form_type, released: true);
        }

        return $lead;
    }

    /**
     * Dispatched outside the lead's transaction: listeners that run at its commit
     * would otherwise throw out of it, after the lead was already saved.
     */
    private function announce(Lead $lead, FormType $formType, bool $released = false): void
    {
        try {
            LeadCreated::dispatch($lead->id, $lead->workspace_id, $lead->website_id, $formType->value, $released);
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
     * The intake input a stored submission was made from, read back from its answers.
     */
    private function inputFrom(FormSubmission $submission): IntakeSubmission
    {
        $answer = static function (string $key) use ($submission): ?string {
            foreach ($submission->answers as $answer) {
                if ($answer['key'] === $key && is_scalar($answer['value']) && trim((string) $answer['value']) !== '') {
                    return trim((string) $answer['value']);
                }
            }

            return null;
        };

        return new IntakeSubmission(
            workspaceId: $submission->workspace_id,
            websiteId: $submission->website_id,
            formType: $submission->form_type->value,
            locale: $submission->locale,
            pageId: $submission->page_id,
            sectionId: $submission->section_id,
            serviceId: $submission->service_id,
            answers: $submission->answers,
            name: $answer('name'),
            email: $answer('email'),
            phone: $answer('phone'),
            message: $answer('message'),
            utm: $submission->only(FormSubmission::UTM_KEYS),
            source: $submission->source?->value,
        );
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
