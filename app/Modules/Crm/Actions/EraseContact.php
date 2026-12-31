<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Events\ContactErased;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Platform\Contracts\AuditLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Erases a contact at their request (P3-13): their name, email, phone and company, the
 * message of each of their leads, the answers of their form submissions with
 * the browser details kept for spam checks and the files sent with them (S27), the notes written about them (P3-04,
 * with their timeline entries) and the notes they left with appointment requests
 * (P3-16). Contacts merged into this one (P3-03) are erased the same way, and the
 * merge entries keep only their counts. The contact, its
 * leads, appointments and tags with their statuses, dates, websites and services
 * stay, so counts and reports still add up.
 * Each lead's timeline says who erased it, and the audit log keeps the counts.
 * Other modules erase what they hold on ContactErased (the client's reviews).
 * Erasing an erased contact changes nothing.
 */
final class EraseContact
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * @return array{leads: int, submissions: int, files: int, notes: int, appointments: int, merged_contacts: int}
     */
    public function handle(Contact $contact, User $actor): array
    {
        if ($contact->isErased()) {
            return ['leads' => 0, 'submissions' => 0, 'files' => 0, 'notes' => 0, 'appointments' => 0, 'merged_contacts' => 0];
        }

        return DB::transaction(function () use ($contact, $actor): array {
            $leads = Lead::withTrashed()->where('contact_id', $contact->id)->get(['id', 'submission_id']);
            $submissions = FormSubmission::query()
                ->where('contact_id', $contact->id)
                ->orWhereIn('id', $leads->pluck('submission_id')->filter()->all())
                ->with('media')
                ->get();

            $erased = [
                'name' => null,
                'email' => null,
                'email_normalized' => null,
                'phone' => null,
                'phone_e164' => null,
                'company' => null,
                'erased_at' => now(),
            ];
            $contact->forceFill($erased)->save();
            $mergedContacts = $this->eraseMergedContacts($contact, $erased);

            Lead::withTrashed()->where('contact_id', $contact->id)->update(['message' => null]);
            $notes = CrmNote::query()->where('contact_id', $contact->id)->delete();
            $appointments = Appointment::query()->where('contact_id', $contact->id)->update(['notes' => null]);

            foreach ($submissions as $submission) {
                $submission->forceFill(['answers' => [], 'files_issue' => null, 'ip_hash' => null, 'user_agent' => null, 'referrer' => null])->save();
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

            ContactErased::dispatch($contact->id, $contact->workspace_id, array_values($leads->pluck('id')->all()));

            $counts = ['leads' => $leads->count(), 'submissions' => $submissions->count(), 'files' => $this->eraseFiles($submissions), 'notes' => $notes, 'appointments' => $appointments, 'merged_contacts' => $mergedContacts];

            $this->audit->record((int) $actor->getKey(), 'crm.contact_erased', AuditLog::CONTACT, $contact->id, $counts);

            return $counts;
        });
    }

    /**
     * Deletes the files sent with the submissions. It runs last: files cannot be brought back
     * by a rollback, and an erasure that stops there is simply asked for again.
     *
     * @param  Collection<int, FormSubmission>  $submissions
     */
    private function eraseFiles(Collection $submissions): int
    {
        $files = $submissions->flatMap(static fn (FormSubmission $submission): Collection => $submission->media);
        $files->each(static fn (Media $file): ?bool => $file->delete());

        return $files->count();
    }

    /**
     * The contacts merged into this one keep their own rows, soft-deleted, and each
     * merge entry names one with its details: both are erased, the counts stay.
     *
     * @param  array<string, mixed>  $erased
     */
    private function eraseMergedContacts(Contact $contact, array $erased): int
    {
        $merges = CrmActivity::query()->where('contact_id', $contact->id)->where('type', ActivityType::ContactMerged)->get();
        $duplicateIds = $merges->map(static fn (CrmActivity $merge): mixed => $merge->payload['duplicate_id'] ?? null)->filter(static fn (mixed $id): bool => is_string($id))->values()->all();

        foreach ($merges as $merge) {
            $merge->forceFill(['payload' => [...($merge->payload ?? []), 'name' => null, 'email' => null, 'phone' => null, 'erased' => true]])->save();
        }

        return $duplicateIds === [] ? 0 : Contact::withTrashed()->whereKey($duplicateIds)->update($erased);
    }
}
