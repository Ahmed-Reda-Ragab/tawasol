<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\QuestionsField;
use App\Modules\Sites\Enums\FormFieldType;
use App\Modules\Sites\Enums\ReadyForm;

/**
 * The questions of a ready-made form (S28) as a form section stores them. A question that
 * takes files is left out while the plan has no file questions, so a ready-made form can
 * always be saved.
 */
final class ReadyForms
{
    public function __construct(private readonly PaidQuestions $paid) {}

    /**
     * @return list<array{label: string, type: string, options: string, required: bool, show_when: string}>
     */
    public function questions(ReadyForm $form, Locale $locale): array
    {
        $questions = [];

        foreach ($this->included($form) as $key => [$type, $required]) {
            $options = __("ready_forms.{$form->value}.questions.{$key}.options", [], $locale->value);

            $questions[] = [
                'label' => (string) __("ready_forms.{$form->value}.questions.{$key}.label", [], $locale->value),
                'type' => $type->value,
                'options' => is_array($options) ? implode("\n", $options) : '',
                'required' => $required,
                QuestionsField::CONDITION => '',
            ];
        }

        return $questions;
    }

    /**
     * Every ready-made form for the editor's list of questions: each question's shared parts
     * once, and its words in every language of the website.
     *
     * @param  list<Locale>  $locales
     * @return list<array{key: string, label: string, items: list<array{shared: array<string, mixed>, translated: array<string, array{label: string, options: string}>}>}>
     */
    public function forEditor(array $locales): array
    {
        return array_map(function (ReadyForm $form) use ($locales): array {
            $items = [];

            foreach ($locales as $locale) {
                foreach ($this->questions($form, $locale) as $position => $question) {
                    $items[$position]['shared'] = ['type' => $question['type'], 'required' => $question['required']];
                    $items[$position]['translated'][$locale->value] = ['label' => $question['label'], 'options' => $question['options']];
                }
            }

            return ['key' => $form->value, 'label' => $form->label(), 'items' => array_values($items)];
        }, ReadyForm::cases());
    }

    /**
     * @return array<string, array{0: FormFieldType, 1: bool}>
     */
    private function included(ReadyForm $form): array
    {
        $files = $this->paid->unlocked(PaidQuestions::FILES);

        return array_filter($form->questions(), static fn (array $question): bool => $files || $question[0] !== FormFieldType::File);
    }
}
