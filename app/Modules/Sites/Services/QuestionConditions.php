<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\DTOs\Fields\ConditionField;
use App\Modules\Sites\DTOs\Fields\QuestionsField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * Who may ask a custom question only after a certain answer (S26): the current workspace
 * when its plan includes forms.conditions. A condition that is already there stays, works
 * and can be removed after the plan drops; only a new or changed one is refused.
 */
final class QuestionConditions
{
    public const string FEATURE = 'forms.conditions';

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
    ) {}

    public function unlocked(): bool
    {
        return $this->entitlements->for($this->current->require())->allows(self::FEATURE);
    }

    /**
     * Whether the questions may be saved over the stored ones.
     */
    public function canSave(mixed $questions, mixed $stored): bool
    {
        return array_diff_assoc($this->conditions($questions), $this->conditions($stored)) === [] || $this->unlocked();
    }

    /**
     * @return array<string, string> question id (or its position) => its condition
     */
    private function conditions(mixed $questions): array
    {
        $conditions = [];

        foreach (array_values(is_array($questions) ? $questions : []) as $position => $question) {
            if (is_array($question) && ConditionField::parse($question[QuestionsField::CONDITION] ?? null) !== null) {
                $conditions['q'.(RepeaterField::itemId($question) ?? $position)] = (string) $question[QuestionsField::CONDITION];
            }
        }

        return $conditions;
    }
}
