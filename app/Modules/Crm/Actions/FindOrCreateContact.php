<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Services\TextInput;
use App\Support\Phone\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds the person behind a submission among the workspace's contacts, or adds
 * them (plan §6.1). A contact matches by normalized email (trimmed and
 * lowercased; Gmail dots are kept) or by E.164 phone. When several match, one
 * matching both wins, then an email match, then a phone match, oldest first.
 *
 * A match only gains the details it was missing: what the owner already has is
 * never replaced, and never blanked.
 */
final class FindOrCreateContact
{
    public function handle(IntakeSubmission $input): Contact
    {
        $name = TextInput::clip($input->name, 255);
        $email = TextInput::clip($input->email, 255);
        $emailNormalized = $email !== null ? mb_strtolower($email) : null;
        $phone = TextInput::clip($input->phone, 50);
        $phoneE164 = PhoneNumber::toE164($phone, (string) config('crm.phone_region'));
        $locale = TextInput::clip($input->locale, 5);

        $contact = $this->match($emailNormalized, $phoneE164);

        if ($contact === null) {
            return Contact::query()->create([
                'name' => $name,
                'email' => $email,
                'email_normalized' => $emailNormalized,
                'phone' => $phone,
                'phone_e164' => $phoneE164,
                'locale' => $locale,
                'source_origin' => $input->appointment !== null ? LeadOrigin::Appointment : LeadOrigin::from($input->origin),
                'source_website_id' => $input->websiteId,
                'first_seen_at' => now(),
                'last_activity_at' => now(),
            ]);
        }

        $missing = array_filter([
            'name' => $contact->name === null ? $name : null,
            'locale' => $contact->locale === null ? $locale : null,
        ]);

        if ($contact->email_normalized === null && $emailNormalized !== null) {
            $missing += ['email' => $email, 'email_normalized' => $emailNormalized];
        }

        if ($contact->phone_e164 === null && $phoneE164 !== null) {
            $missing += ['phone' => $phone, 'phone_e164' => $phoneE164];
        } elseif ($contact->phone === null && $phone !== null) {
            $missing += ['phone' => $phone];
        }

        $contact->fill([...$missing, 'last_activity_at' => now()])->save();

        return $contact;
    }

    private function match(?string $email, ?string $phoneE164): ?Contact
    {
        if ($email === null && $phoneE164 === null) {
            return null;
        }

        $candidates = Contact::query()
            ->where(static function (Builder $query) use ($email, $phoneE164): void {
                $query->when($email !== null, static fn (Builder $query): Builder => $query->orWhere('email_normalized', $email))
                    ->when($phoneE164 !== null, static fn (Builder $query): Builder => $query->orWhere('phone_e164', $phoneE164));
            })
            ->oldest()
            ->oldest('id')
            ->get();

        $matchesEmail = static fn (Contact $contact): bool => $email !== null && $contact->email_normalized === $email;
        $matchesPhone = static fn (Contact $contact): bool => $phoneE164 !== null && $contact->phone_e164 === $phoneE164;

        return $candidates->first(static fn (Contact $contact): bool => $matchesEmail($contact) && $matchesPhone($contact))
            ?? $candidates->first($matchesEmail)
            ?? $candidates->first($matchesPhone);
    }
}
