<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Platform\Contracts\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Erases a contact at their request (P3-13): their name, email and phone, the
 * message of each of their leads, the answers of their form submissions with
 * the browser details kept for spam checks, the notes written about them (P3-04,
 * with their timeline entries) and the notes they left with appointment requests
 * (P3-16). The contact, its
 * leads, appointments and tags with their statuses, dates, websites and services
 * stay, so counts and reports still add up.
 * Each lead's timeline says who erased it, and the audit log keeps the counts.
 * Erasing an erased contact changes nothing.
 */
final class EraseContact
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * @return array{leads: int, submissions: int, notes: int, appointments: int}
     */
    public function handle(Contact $contact, User $actor): array
    {
        if ($contact->isErased()) {
            return ['leads' => 0, 'submissions' => 0, 'notes' => 0, 'appointments' => 0];
        }

        return DB::transaction(function () use ($contact, $actor): array {
            $leads = Lead::withTrashed()->where('contact_id', $contact->id)->get(['id', 'submission_id']);
            $submissions = FormSubmission::query()
                ->where('contact_id', $contact->id)
                ->orWhereIn('id', $leads->pluck('submission_id')->filter()->all())
                ->get();

            $contact->forceFill([
                'name' => null,
                'email' => null,
                'email_normalized' => null,
                'phone' => null,
                'phone_e164' => null,
                'erased_at' => now(),
            ])->save();

            Lead::withTrashed()->where('contact_id', $contact->id)->update(['message' => null]);
            $notes = CrmNote::query()->where('contact_id', $contact->id)->delete();
            $appointments = Appointment::query()->where('contact_id', $contact->id)->update(['notes' => null]);

            foreach ($submissions as $submission) {
                $submission->forceFill(['answers' => [], 'ip_hash' => null, 'user_agent' => null, 'referrer' => null])->save();
            }

            foreach ($leads as $lead) {
                CrmActivity::query()->create([
                    'lead_id' => $lead->id,
                    'contact_id' => $contact->id,
                    'type' => ActivityType::ContactErased,
                    'actor_id' => $actor->getKey(),
                    'occurred_at' => now(),
                ]);
            }

            $counts = ['leads' => $leads->count(), 'submissions' => $submissions->count(), 'notes' => $notes, 'appointments' => $appointments];

            $this->audit->record((int) $actor->getKey(), 'crm.contact_erased', AuditLog::CONTACT, $contact->id, $counts);

            return $counts;
        });
    }
}
