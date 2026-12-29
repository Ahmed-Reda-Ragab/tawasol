<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\FormSubmission;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the spam folder lists (P3-08): the current workspace's submissions held as spam,
 * without a lead, for a reason other than the honeypot (bots stay out of it).
 */
final class SpamFolder
{
    /**
     * @return Builder<FormSubmission>
     */
    public function query(): Builder
    {
        return FormSubmission::query()
            ->where('spam_verdict', SpamVerdict::Spam)
            ->whereNull('lead_id')
            ->whereIn('spam_reason', array_map(static fn (SpamReason $reason): string => $reason->value, SpamReason::inFolder()));
    }

    public function count(): int
    {
        return $this->query()->count();
    }

    /**
     * Whether the submission is waiting in the folder.
     */
    public function holds(FormSubmission $submission): bool
    {
        return $submission->spam_verdict === SpamVerdict::Spam
            && $submission->lead_id === null
            && $submission->spam_reason !== null
            && in_array($submission->spam_reason, SpamReason::inFolder(), true);
    }

    /**
     * An answer of the submission by its key, as text; null when it is empty.
     */
    public static function answer(FormSubmission $submission, string $key): ?string
    {
        foreach ($submission->answers as $answer) {
            if ($answer['key'] === $key && is_scalar($answer['value']) && trim((string) $answer['value']) !== '') {
                return trim((string) $answer['value']);
            }
        }

        return null;
    }
}
