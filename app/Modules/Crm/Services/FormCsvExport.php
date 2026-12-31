<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\FormSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The CSV of one form's submissions (S27), newest first: a row per submission and a column
 * per question, named as in its latest submission. A question that was removed since keeps
 * its column while an answer to it is there. Spam is left out. Every cell is safe
 * (CrmCsvExport::cell()). Reads through the workspace scope.
 */
final class FormCsvExport
{
    private const int CHUNK = 200;

    /**
     * How many submissions the form has.
     */
    public function count(string $sectionId): int
    {
        return $this->submissions($sectionId)->count();
    }

    /**
     * @return iterable<list<string>>
     */
    public function rows(string $sectionId, string $timezone): iterable
    {
        $questions = $this->questions($sectionId);

        yield array_map(CrmCsvExport::cell(...), [
            __('data.csv.leads.received'),
            __('data.csv.leads.status'),
            __('data.csv.leads.source'),
            ...array_values($questions),
        ]);

        $submissions = $this->submissions($sectionId)
            ->with(['lead' => static fn (BelongsTo $lead): BelongsTo => $lead->withTrashed()])
            ->lazyByIdDesc(self::CHUNK);

        foreach ($submissions as $submission) {
            $answers = array_column($submission->answers, 'value', 'key');

            yield array_map(CrmCsvExport::cell(...), [
                $submission->created_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i'),
                $submission->lead?->status->label(),
                ($submission->lead->source ?? $submission->source)?->label(),
                ...array_map(static fn (string|int $key): ?string => AnswerText::format($answers[$key] ?? null), array_keys($questions)),
            ]);
        }
    }

    /**
     * The answers are encrypted, so the columns are found by reading them all once.
     *
     * @return array<string, string> answer key => its latest label
     */
    private function questions(string $sectionId): array
    {
        $questions = [];

        foreach ($this->submissions($sectionId)->select(['id', 'workspace_id', 'answers'])->lazyByIdDesc(self::CHUNK) as $submission) {
            foreach ($submission->answers as $answer) {
                $questions[$answer['key']] ??= $answer['label'] !== '' ? $answer['label'] : $answer['key'];
            }
        }

        return $questions;
    }

    /**
     * @return Builder<FormSubmission>
     */
    private function submissions(string $sectionId): Builder
    {
        return FormSubmission::query()->where('section_id', $sectionId)->where('spam_verdict', '!=', SpamVerdict::Spam);
    }
}
