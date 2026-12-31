<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

use App\Modules\Sites\Enums\FormFieldType;
use App\Modules\Sites\Services\PaidQuestions;
use Closure;

/**
 * The owner's custom questions on a form section (P1-43): up to twenty (S26), each with a label
 * per language, a type, options per language for a choice, and a required toggle. It is
 * an ordinary list in the editor, and every question keeps its list item id for good,
 * so its answers stay matched to it (key "q_{id}") after it is moved or renamed.
 *
 * A choice's options are a text per language, one option per line. The lines of every
 * language are matched by position: line 2 in Arabic is line 2 in English. A choice
 * needs 2 to 10 lines; a question of another type ignores its options.
 *
 * A question may be asked only after one answer to an earlier choice or yes/no question
 * (S26, ConditionField).
 *
 * With `readyForms` the editor also offers ready-made questions to add in one click (S28).
 */
final readonly class QuestionsField extends RepeaterField
{
    public const int MAX_QUESTIONS = 20;

    public const string CONDITION = 'show_when';

    public const int MIN_OPTIONS = 2;

    public const int MAX_OPTIONS = 10;

    public function __construct(string $key, string $label, ?string $hint = null, public bool $readyForms = false)
    {
        $types = [];

        foreach (FormFieldType::questionTypes() as $type) {
            $types[$type->value] = "forms.question_types.{$type->value}";
        }

        parent::__construct($key, $label, [
            new TextField('label', 'sections.fields.question_label', required: true, maxLength: 200),
            new SelectField('type', 'sections.fields.question_type', $types, required: true, features: [FormFieldType::File->value => PaidQuestions::FILES]),
            new TextareaField('options', 'sections.fields.question_options', hint: 'sections.hints.question_options', maxLength: 1000, rows: 4),
            new ToggleField('required', 'sections.fields.question_required'),
            new ConditionField(self::CONDITION, 'sections.fields.question_condition'),
        ], hint: $hint, maxItems: self::MAX_QUESTIONS);
    }

    public function valueRules(): array
    {
        return [
            ...parent::valueRules(),
            static function (string $attribute, mixed $value, Closure $fail): void {
                $answers = [];

                foreach (array_values(is_array($value) ? $value : []) as $index => $question) {
                    $type = is_array($question) && is_string($question['type'] ?? null) ? FormFieldType::tryFrom($question['type']) : null;

                    if (! is_array($question) || $type === null) {
                        continue;
                    }

                    $condition = ConditionField::parse($question[self::CONDITION] ?? null);

                    if ($condition !== null && ! in_array($condition['value'], $answers[$condition['question']] ?? [], true)) {
                        $fail('editor.questions.condition')->translate(['position' => $index + 1]);
                    }

                    $answers[(string) self::itemId($question)] = match (true) {
                        $type->hasOwnOptions() => array_map(static fn (int $line): string => (string) ($line + 1), array_keys(self::optionLines($question['options'] ?? null))),
                        $type === FormFieldType::YesNo => ['yes', 'no'],
                        default => [],
                    };

                    if (! $type->hasOwnOptions()) {
                        continue;
                    }

                    $count = count(self::optionLines($question['options'] ?? null));

                    if ($count < self::MIN_OPTIONS || $count > self::MAX_OPTIONS) {
                        $fail('editor.questions.choice_options')->translate([
                            'position' => $index + 1,
                            'min' => self::MIN_OPTIONS,
                            'max' => self::MAX_OPTIONS,
                        ]);
                    }
                }
            },
        ];
    }

    /**
     * The options of a choice: its non-empty lines, trimmed, in order.
     *
     * @return list<string>
     */
    public static function optionLines(mixed $options): array
    {
        if (! is_string($options)) {
            return [];
        }

        $lines = array_map(trim(...), preg_split('/\R/u', $options) ?: []);

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }
}
