<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Forms;

use App\Enums\Locale;
use App\Modules\Sites\Enums\AfterSubmit;
use App\Modules\Sites\Enums\FormFieldType;
use InvalidArgumentException;

/**
 * Everything a form section asks and accepts, in every website language (plan §6.2, D16):
 * its visible standard fields, the owner's custom questions, the button label, the
 * thank-you message and what happens after a submit.
 *
 * Built by FormSectionType::schema() from the section's content, stored per section in the
 * published snapshot (website_versions.snapshot.form_schemas[sectionId]) with toArray(),
 * and read back with fromArray(). The public endpoint validates with rules() and hands
 * answers() to the CRM; it never builds rules from the request.
 */
final readonly class FormSchema
{
    public const int VERSION = 1;

    /** Custom question keys are this prefix plus the question's stable id. */
    public const string QUESTION_PREFIX = 'q_';

    /** The hidden input that names the section a form belongs to. */
    public const string SECTION_INPUT = 'section_id';

    /** The hidden input with the language the visitor saw the form in. */
    public const string LOCALE_INPUT = 'locale';

    /** The hidden input that carries the signed form token (P1-11, FormTokens). */
    public const string TOKEN_INPUT = 'form_token';

    /**
     * The honeypot: an input hidden from people that bots fill in (P1-11). A form sent with
     * it filled is kept as spam and answered like any other.
     */
    public const string HONEYPOT_INPUT = 'homepage';

    /** The chosen add-ons of the chosen service (S25): ids, read live from the catalog. */
    public const string ADDONS_INPUT = 'service_addons';

    /** The error key of messages about the whole form rather than one input (P1-11). */
    public const string FORM_ERROR = 'form';

    /**
     * The session flash the endpoint sets after a submit without JavaScript:
     * ['section' => sectionId, 'whatsapp' => url|null]. The form then shows its thank-you message.
     */
    public const string FLASH = 'site_form';

    /**
     * @param  list<string>  $locales  the website languages the labels are given in, the default first
     * @param  list<FormField>  $fields  the visible standard fields, in their order
     * @param  list<FormField>  $questions  the custom questions, in their order
     * @param  array<string, string>  $submitLabels  locale code => the button label
     * @param  array<string, string>  $successMessages  locale code => the thank-you message
     */
    public function __construct(
        public string $formType,
        public string $sectionId,
        public array $locales,
        public array $fields,
        public array $questions,
        public array $submitLabels,
        public array $successMessages,
        public AfterSubmit $afterSubmit = AfterSubmit::Message,
    ) {}

    /**
     * The key of the custom question with this id.
     */
    public static function questionKey(string $id): string
    {
        return self::QUESTION_PREFIX.$id;
    }

    /**
     * Every input in the order the visitor meets it: the standard fields, then the custom questions.
     *
     * @return list<FormField>
     */
    public function inputs(): array
    {
        return [...$this->fields, ...$this->questions];
    }

    /**
     * The form as this visitor met it (S26): without the questions whose condition their
     * answers do not meet, so such a question is neither required nor kept. A question that
     * waits for one that was not asked is not asked either.
     *
     * @param  array<array-key, mixed>  $input  the answers as sent
     */
    public function asked(array $input): self
    {
        $questions = [];
        $given = [];

        foreach ($this->inputs() as $field) {
            $when = $field->showWhen;

            if ($when !== null && ! in_array($when['value'], $given[$when['key']] ?? [], true)) {
                continue;
            }

            $value = $input[$field->key] ?? null;
            $given[$field->key] = array_map(strval(...), array_filter(is_array($value) ? $value : [$value], is_scalar(...)));

            if ($field->isQuestion()) {
                $questions[] = $field;
            }
        }

        return new self($this->formType, $this->sectionId, $this->locales, $this->fields, $questions, $this->submitLabels, $this->successMessages, $this->afterSubmit);
    }

    public function input(string $key): ?FormField
    {
        foreach ($this->inputs() as $input) {
            if ($input->key === $key) {
                return $input;
            }
        }

        return null;
    }

    /**
     * Validation rules for a submit, keyed by input. Only the inputs of the schema are
     * validated, so anything else the request carries (a hidden field, a forged one) is
     * never part of the validated data.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->inputs() as $input) {
            $rules[$input->key] = $input->rules;

            if ($input->type === FormFieldType::MultiChoice) {
                $rules[$input->key.'.*'] = ['string', 'in:'.implode(',', array_map(static fn (FormOption $option): string => $option->value, $input->options))];
            }

            if ($input->type === FormFieldType::File) {
                $extensions = implode(',', (array) config('sites.forms.files.extensions'));
                $rules[$input->key][] = 'max:'.(int) config('sites.forms.files.max_count');
                $rules[$input->key.'.*'] = ['bail', 'file', "mimes:{$extensions}", "extensions:{$extensions}", 'max:'.(int) config('sites.forms.files.max_kb')];
            }
        }

        return $rules;
    }

    /**
     * Readable names for validation messages, in the visitor's language.
     *
     * @return array<string, string>
     */
    public function attributes(Locale $locale): array
    {
        $names = [];

        foreach ($this->inputs() as $input) {
            $names[$input->key] = $input->label($locale);
        }

        return $names;
    }

    /**
     * Messages for the files of a file question, in the visitor's language.
     *
     * @return array<string, string>
     */
    public function messages(Locale $locale): array
    {
        $limits = self::fileLimits();
        $messages = [];

        foreach ($this->fileInputs() as $input) {
            $type = (string) __('forms.files.type', $limits, $locale->value);
            $size = (string) __('forms.files.size', $limits, $locale->value);
            $messages[$input->key.'.max'] = (string) __('forms.files.count', $limits, $locale->value);
            $messages += array_fill_keys([$input->key.'.*.file', $input->key.'.*.mimes', $input->key.'.*.extensions'], $type);
            $messages += array_fill_keys([$input->key.'.*.max', $input->key.'.*.uploaded'], $size);
        }

        return $messages;
    }

    /**
     * The inputs that take files (S27).
     *
     * @return list<FormField>
     */
    public function fileInputs(): array
    {
        return array_values(array_filter($this->inputs(), static fn (FormField $input): bool => $input->type === FormFieldType::File));
    }

    /**
     * The limits of a file question as its messages name them.
     *
     * @return array{count: int, size: int, total: int}
     */
    public static function fileLimits(): array
    {
        return [
            'count' => (int) config('sites.forms.files.max_count'),
            'size' => intdiv((int) config('sites.forms.files.max_kb'), 1024),
            'total' => intdiv((int) config('sites.forms.max_upload_bytes'), 1024 * 1024),
        ];
    }

    /**
     * The answers to hand to the CRM: one entry per input of the schema that has a value,
     * in the schema's order, labelled in the visitor's language as the form reads now.
     * A choice is given by its option's label, several by all of theirs; a yes/no and a ticked consent box by the
     * word for yes or no; files by their names. Keys the schema does not have are ignored.
     *
     * @param  array<string, mixed>  $validated  the validated input
     * @return list<array{key: string, label: string, value: string, type: string}>
     */
    public function answers(array $validated, Locale $locale): array
    {
        $answers = [];

        foreach ($this->inputs() as $input) {
            $value = $this->answerValue($input, $validated[$input->key] ?? null, $locale);

            if ($value !== null) {
                $answers[] = ['key' => $input->key, 'label' => $input->label($locale), 'value' => $value, 'type' => $input->type->value];
            }
        }

        return $answers;
    }

    public function submitLabel(Locale $locale): string
    {
        return FormField::pickLabel($this->submitLabels, $locale) ?? '';
    }

    public function successMessage(Locale $locale): string
    {
        return FormField::pickLabel($this->successMessages, $locale) ?? '';
    }

    /**
     * The schema as stored in the snapshot.
     *
     * @return array{version: int, form_type: string, section_id: string, locales: list<string>, fields: list<array<string, mixed>>, questions: list<array<string, mixed>>, submit_label: array<string, string>, success_message: array<string, string>, after_submit: string}
     */
    public function toArray(): array
    {
        return [
            'version' => self::VERSION,
            'form_type' => $this->formType,
            'section_id' => $this->sectionId,
            'locales' => $this->locales,
            'fields' => array_map(static fn (FormField $field): array => $field->toArray(), $this->fields),
            'questions' => array_map(static fn (FormField $field): array => $field->toArray(), $this->questions),
            'submit_label' => $this->submitLabels,
            'success_message' => $this->successMessages,
            'after_submit' => $this->afterSubmit->value,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data  the output of toArray()
     *
     * @throws InvalidArgumentException when the form type is missing, or a field is malformed
     */
    public static function fromArray(array $data): self
    {
        $formType = $data['form_type'] ?? null;

        if (! is_string($formType) || $formType === '') {
            throw new InvalidArgumentException('A form schema needs a form type.');
        }

        $fieldsOf = static fn (mixed $list): array => array_values(array_map(
            static fn (array $field): FormField => FormField::fromArray($field),
            array_filter(is_array($list) ? $list : [], is_array(...)),
        ));

        return new self(
            $formType,
            is_string($data['section_id'] ?? null) ? $data['section_id'] : '',
            array_values(array_filter(is_array($data['locales'] ?? null) ? $data['locales'] : [], is_string(...))),
            $fieldsOf($data['fields'] ?? []),
            $fieldsOf($data['questions'] ?? []),
            FormField::labelsFrom($data['submit_label'] ?? null),
            FormField::labelsFrom($data['success_message'] ?? null),
            AfterSubmit::fromSetting($data['after_submit'] ?? null),
        );
    }

    /**
     * The answer as text, or null when the visitor left the input empty.
     */
    private function answerValue(FormField $input, mixed $value, Locale $locale): ?string
    {
        if ($input->type === FormFieldType::Consent) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) || $value === 'on'
                ? (string) __('forms.yes', [], $locale->value)
                : null;
        }

        if ($input->type === FormFieldType::MultiChoice) {
            $chosen = array_filter($input->options, static fn (FormOption $option): bool => is_array($value) && in_array($option->value, $value, true));

            return $chosen === [] ? null : implode(
                (string) __('sections.list_separator', [], $locale->value),
                array_map(static fn (FormOption $option): string => $option->label($locale), $chosen),
            );
        }

        if ($input->type === FormFieldType::File) {
            $names = array_filter(is_array($value) ? $value : [], is_string(...));

            return $names === [] ? null : implode((string) __('sections.list_separator', [], $locale->value), $names);
        }

        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        return $input->type->hasOptions() ? ($input->option($text)?->label($locale) ?? $text) : $text;
    }
}
