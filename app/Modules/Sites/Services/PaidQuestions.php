<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\DTOs\Fields\ConditionField;
use App\Modules\Sites\DTOs\Fields\QuestionsField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\Enums\FormFieldType;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * The custom questions that need a plan feature: one asked only after a certain answer (S26)
 * and one that takes files (S27). What is already there stays, works and can be removed
 * after the plan drops; only a new or changed one is refused.
 */
final class PaidQuestions
{
    public const string CONDITIONS = 'forms.conditions';

    public const string FILES = 'forms.files';

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
    ) {}

    public function unlocked(string $feature): bool
    {
        return $this->entitlements->for($this->current->require())->allows($feature);
    }

    /**
     * The missing features that saving the questions over the stored ones would need.
     *
     * @return list<string>
     */
    public function missing(mixed $questions, mixed $stored): array
    {
        return array_values(array_filter(
            [self::CONDITIONS, self::FILES],
            fn (string $feature): bool => array_diff_assoc($this->uses($feature, $questions), $this->uses($feature, $stored)) !== [] && ! $this->unlocked($feature),
        ));
    }

    /**
     * @return array<string, string> question id (or its position) => its condition, or its file type
     */
    private function uses(string $feature, mixed $questions): array
    {
        $uses = [];

        foreach (array_values(is_array($questions) ? $questions : []) as $position => $question) {
            if (! is_array($question)) {
                continue;
            }

            $use = match ($feature) {
                self::CONDITIONS => ConditionField::parse($question[QuestionsField::CONDITION] ?? null) !== null ? (string) $question[QuestionsField::CONDITION] : null,
                default => ($question['type'] ?? null) === FormFieldType::File->value ? FormFieldType::File->value : null,
            };

            if ($use !== null) {
                $uses['q'.(RepeaterField::itemId($question) ?? $position)] = $use;
            }
        }

        return $uses;
    }
}
