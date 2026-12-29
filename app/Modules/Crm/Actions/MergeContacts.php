<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Merges a duplicate contact into the one kept (P3-03): its leads (deleted ones too),
 * notes, form submissions, appointment requests (P3-16) and timeline move to the kept
 * contact, its tags are added
 * to the kept contact's, and the kept contact takes the details it lacks (name, email,
 * phone, company, language). The kept contact is a customer if either was, first seen
 * when the earlier was. A ContactMerged activity records what moved and which contact
 * was merged, so erasing the kept contact can reach it too; the duplicate is then
 * soft-deleted. All of it in one transaction, with both contacts locked, so two
 * merges at once cannot move the same records twice.
 */
final class MergeContacts
{
    /** The details the kept contact takes from the duplicate when it has none. */
    private const array DETAILS = ['name', 'email', 'phone', 'company', 'locale'];

    /**
     * What a merge would move and fill, for the preview.
     *
     * @return array{leads: int, notes: int, submissions: int, tags: int, activities: int, details: list<string>}
     */
    public function preview(Contact $kept, Contact $duplicate): array
    {
        $keptTagIds = $kept->tags()->pluck('tags.id')->all();

        return [
            'leads' => Lead::query()->where('contact_id', $duplicate->id)->count(),
            'notes' => CrmNote::query()->where('contact_id', $duplicate->id)->count(),
            'submissions' => FormSubmission::query()->where('contact_id', $duplicate->id)->count(),
            'tags' => $duplicate->tags()->whereKeyNot($keptTagIds)->count(),
            'activities' => CrmActivity::query()->where('contact_id', $duplicate->id)->count(),
            'details' => $this->filledDetails($kept, $duplicate),
        ];
    }

    /**
     * @return array{leads: int, notes: int, submissions: int, tags: int, activities: int, details: list<string>} what moved
     *
     * @throws ModelNotFoundException when either contact is gone (merged or deleted meanwhile)
     */
    public function handle(Contact $kept, Contact $duplicate, User $actor): array
    {
        if ($kept->is($duplicate)) {
            throw new InvalidArgumentException('A contact cannot be merged into itself.');
        }

        return DB::transaction(function () use ($kept, $duplicate, $actor): array {
            $locked = Contact::query()->whereKey([$kept->id, $duplicate->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $kept = $locked->get($kept->id) ?? throw (new ModelNotFoundException)->setModel(Contact::class, [$kept->id]);
            $duplicate = $locked->get($duplicate->id) ?? throw (new ModelNotFoundException)->setModel(Contact::class, [$duplicate->id]);

            $moved = $this->preview($kept, $duplicate);
            $tagIds = $duplicate->tags()->pluck('tags.id')->all();

            Lead::withTrashed()->where('contact_id', $duplicate->id)->update(['contact_id' => $kept->id]);
            CrmNote::query()->where('contact_id', $duplicate->id)->update(['contact_id' => $kept->id]);
            FormSubmission::query()->where('contact_id', $duplicate->id)->update(['contact_id' => $kept->id]);
            Appointment::query()->where('contact_id', $duplicate->id)->update(['contact_id' => $kept->id]);
            CrmActivity::query()->where('contact_id', $duplicate->id)->update(['contact_id' => $kept->id]);

            $kept->tags()->syncWithoutDetaching($tagIds);
            $duplicate->tags()->detach();

            $kept->fill($this->missingDetails($kept, $duplicate) + $this->combined($kept, $duplicate))->save();
            $duplicate->delete();

            CrmActivity::query()->create([
                'contact_id' => $kept->id,
                'type' => ActivityType::ContactMerged,
                'payload' => [
                    'duplicate_id' => $duplicate->id,
                    'name' => $duplicate->displayName(),
                    'email' => $duplicate->email,
                    'phone' => $duplicate->phone ?? $duplicate->phone_e164,
                    'leads' => $moved['leads'],
                    'notes' => $moved['notes'],
                ],
                'actor_id' => $actor->getKey(),
                'occurred_at' => now(),
            ]);

            return $moved;
        });
    }

    /**
     * The names of the details the kept contact would take, in DETAILS order.
     *
     * @return list<string>
     */
    private function filledDetails(Contact $kept, Contact $duplicate): array
    {
        $missing = $this->missingDetails($kept, $duplicate);

        return array_values(array_filter(self::DETAILS, static fn (string $detail): bool => isset($missing[$detail])
            || ($detail === 'phone' && isset($missing['phone_e164']))));
    }

    /**
     * The duplicate's details the kept contact lacks; an email or a phone number comes
     * with its normalized form.
     *
     * @return array<string, string>
     */
    private function missingDetails(Contact $kept, Contact $duplicate): array
    {
        $missing = [];

        foreach (['name', 'company', 'locale'] as $field) {
            if (blank($kept->getAttribute($field)) && filled($duplicate->getAttribute($field))) {
                $missing[$field] = (string) $duplicate->getAttribute($field);
            }
        }

        if ($kept->email_normalized === null && $duplicate->email_normalized !== null) {
            $missing += ['email' => (string) ($duplicate->email ?? $duplicate->email_normalized), 'email_normalized' => $duplicate->email_normalized];
        }

        if ($kept->phone === null && $kept->phone_e164 === null && ($duplicate->phone !== null || $duplicate->phone_e164 !== null)) {
            $missing += array_filter(['phone' => $duplicate->phone, 'phone_e164' => $duplicate->phone_e164], static fn (?string $value): bool => $value !== null);
        }

        return $missing;
    }

    /**
     * What both contacts add up to: a customer if either was, first seen and first
     * reached through whichever came first, last active whenever either was.
     *
     * @return array<string, mixed>
     */
    private function combined(Contact $kept, Contact $duplicate): array
    {
        $combined = [];

        if ($duplicate->lifecycle_stage === ContactLifecycleStage::Customer) {
            $combined['lifecycle_stage'] = ContactLifecycleStage::Customer;
        }

        if ($duplicate->first_seen_at->lessThan($kept->first_seen_at)) {
            $combined += [
                'first_seen_at' => $duplicate->first_seen_at,
                'source_origin' => $duplicate->source_origin,
                'source_website_id' => $duplicate->source_website_id,
            ];
        }

        if ($duplicate->last_activity_at !== null && ($kept->last_activity_at === null || $duplicate->last_activity_at->greaterThan($kept->last_activity_at))) {
            $combined['last_activity_at'] = $duplicate->last_activity_at;
        }

        return $combined;
    }
}
