<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Crm\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Builds the summary from the lead, its contact (even one since deleted) and
 * the submission it came from.
 */
final class EloquentLeadReader implements LeadReader
{
    public function summary(string $leadId): ?LeadSummary
    {
        $lead = Lead::query()
            ->with(['contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed(), 'submission'])
            ->find($leadId);

        if ($lead === null) {
            return null;
        }

        $contact = $lead->contact;
        $submission = $lead->submission;

        return new LeadSummary(
            id: $lead->id,
            formType: $lead->form_type?->value,
            status: $lead->status->value,
            contactName: $contact->name,
            email: $contact->email,
            phone: $contact->phone,
            phoneE164: $contact->phone_e164,
            message: $lead->message,
            answers: $submission !== null ? $submission->answers : [],
            websiteId: $lead->website_id,
            createdAt: CarbonImmutable::instance($lead->created_at ?? now()),
            locale: ($submission !== null && $submission->locale !== '' ? $submission->locale : null) ?? $contact->locale,
            nextFollowUpAt: $lead->next_follow_up_at !== null ? CarbonImmutable::instance($lead->next_follow_up_at) : null,
        );
    }
}
