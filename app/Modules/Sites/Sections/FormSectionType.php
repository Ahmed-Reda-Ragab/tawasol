<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Sites\DTOs\Fields\ConditionField;
use App\Modules\Sites\DTOs\Fields\Field;
use App\Modules\Sites\DTOs\Fields\FormFieldsField;
use App\Modules\Sites\DTOs\Fields\QuestionsField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\SelectField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Forms\FormField;
use App\Modules\Sites\DTOs\Forms\FormOption;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\Enums\AfterSubmit;
use App\Modules\Sites\Enums\FormFieldType;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * A section whose form writes into CRM intake (plan §6.2, D16): contact, call-back,
 * service request, consultation, and later appointment requests.
 *
 * A form type names its form_type and its standard visitor fields with their defaults.
 * Everything else is shared: the content fields the owner edits (title, intro, which
 * fields show and are required, the consent text, budget ranges when the form asks for a
 * budget, up to twenty custom questions, the button label, the thank-you message and what
 * happens after a submit), and schema(), which turns that content into the FormSchema the
 * page draws with <x-sites.form> and the public endpoint validates.
 */
abstract class FormSectionType extends AbstractSectionType
{
    public const string FIELDS = 'fields';

    public const string QUESTIONS = 'questions';

    public const string BUDGETS = 'budgets';

    public const int MAX_BUDGETS = 8;

    public function __construct(protected readonly ServiceCatalog $catalog) {}

    /**
     * The CRM's form type: contact, callback, service_request, consultation.
     */
    abstract public function formType(): string;

    /**
     * The standard fields this form offers, in the order the visitor meets them, each with
     * whether a new section shows and requires it.
     *
     * @return list<VisitorField>
     */
    abstract public function standardFields(): array;

    final public function category(): SectionCategory
    {
        return SectionCategory::Form;
    }

    /**
     * @return list<Field>
     */
    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            ...$this->ownFields(),
            $this->fieldSettings(),
            new TextField('consent_text', 'sections.fields.consent_text', hint: 'sections.hints.consent_text', maxLength: 300),
            ...($this->offers(VisitorField::BUDGET) ? [new RepeaterField(self::BUDGETS, 'sections.fields.budgets', [
                new TextField('label', 'sections.fields.budget_label', required: true, maxLength: 80),
            ], hint: 'sections.hints.budgets', maxItems: self::MAX_BUDGETS)] : []),
            new QuestionsField(self::QUESTIONS, 'sections.fields.custom_questions', hint: 'sections.hints.custom_questions', readyForms: $this->offersReadyForms()),
            new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
            new TextField('success_message', 'sections.fields.success_message', maxLength: 200),
            new SelectField('after_submit', 'sections.fields.after_submit', [
                AfterSubmit::Message->value => 'sections.options.after_submit.message',
                AfterSubmit::WhatsApp->value => 'sections.options.after_submit.whatsapp',
            ], hint: 'sections.hints.after_submit'),
        ];
    }

    /**
     * Whether the editor offers ready-made questions such as a logo request (S28). Only for
     * forms that ask about a job, never for appointments.
     */
    protected function offersReadyForms(): bool
    {
        return false;
    }

    /**
     * Fields of this type only, shown after the title and introduction (the contact
     * section's direct contacts).
     *
     * @return list<Field>
     */
    protected function ownFields(): array
    {
        return [];
    }

    /**
     * The starting content: the copy under sections.defaults.{key} (with its budget ranges
     * when the form asks for a budget), every standard field with its default flags, the
     * default consent text, no custom questions, and the thank-you message after a submit.
     *
     * @return array<string, mixed>
     */
    public function defaults(Locale $locale, string $presetKey): array
    {
        $line = fn (string $key): string => (string) __("sections.defaults.{$this->key()}.{$key}", [], $locale->value);

        $defaults = [
            'title' => $line('title'),
            'intro' => $line('intro'),
            self::FIELDS => $this->fieldSettings()->defaults(),
            'consent_text' => (string) __('forms.consent_default', [], $locale->value),
            self::QUESTIONS => [],
            'button_label' => $line('button_label'),
            'success_message' => $line('success_message'),
            'after_submit' => AfterSubmit::Message->value,
        ];

        if ($this->offers(VisitorField::BUDGET)) {
            $ranges = __("sections.defaults.{$this->key()}.budgets", [], $locale->value);
            $defaults[self::BUDGETS] = array_map(
                static fn (mixed $range): array => ['label' => is_string($range) ? $range : ''],
                is_array($ranges) ? array_values($ranges) : [],
            );
        }

        return $defaults;
    }

    /**
     * The form as it is shown and validated, in every given language.
     *
     * Shared values (the field flags, question types, the after-submit choice) are read
     * from the first language; text is read in each language and falls back to the first
     * one that has it. A choice without options is left out: the service field while the
     * catalog has no active service, the budget while the owner has no range, a custom
     * choice with fewer than two options.
     *
     * @param  array<string, array<string, mixed>>  $content  each language's content, keyed by locale code (already upgraded)
     * @param  array<string, mixed>  $settings  the section's settings
     * @param  list<Locale>  $locales  the languages to label the schema in, the website's default first
     */
    public function schema(array $content, array $settings, array $locales, string $sectionId = ''): FormSchema
    {
        $codes = array_map(static fn (Locale $locale): string => $locale->value, $locales);
        $first = $this->localeContent($content, $codes[0] ?? '');
        $flags = $this->fieldSettings()->sanitize($first[self::FIELDS] ?? null);
        $fields = [];

        foreach ($this->standardFields() as $visitor) {
            if (! ($flags[$visitor->key]['shown'] ?? false)) {
                continue;
            }

            $options = $this->optionsFor($visitor, $content, $locales);

            if ($visitor->type === FormFieldType::Choice && $options === []) {
                continue;
            }

            $fields[] = FormField::make(
                $visitor->key,
                $visitor->type,
                $flags[$visitor->key]['required'],
                $this->standardLabels($visitor, $content, $codes),
                $visitor->rules,
                $options,
                $visitor->autocomplete,
                $visitor->inputmode,
            );
        }

        return new FormSchema(
            $this->formType(),
            $sectionId,
            $codes,
            $fields,
            $this->questions($content, $codes),
            $this->texts($content, $codes, 'button_label', 'forms.submit'),
            $this->texts($content, $codes, 'success_message', 'forms.success'),
            AfterSubmit::fromSetting($first['after_submit'] ?? null),
        );
    }

    /**
     * Whether this form offers the standard field with this key.
     */
    public function offers(string $key): bool
    {
        foreach ($this->standardFields() as $field) {
            if ($field->key === $key) {
                return true;
            }
        }

        return false;
    }

    /**
     * The editor field holding which standard fields show and are required.
     */
    public function fieldSettings(): FormFieldsField
    {
        return new FormFieldsField(self::FIELDS, 'sections.fields.form_fields', $this->standardFields(), 'sections.hints.form_fields');
    }

    /**
     * The options of a choice in every language: fixed options from forms.php, the active
     * services of the catalog, or the owner's budget ranges. Empty for other inputs.
     *
     * @param  array<string, array<string, mixed>>  $content
     * @param  list<Locale>  $locales
     * @return list<FormOption>
     */
    private function optionsFor(VisitorField $visitor, array $content, array $locales): array
    {
        if ($visitor->type !== FormFieldType::Choice) {
            return [];
        }

        if ($visitor->key === VisitorField::SERVICE) {
            return $this->serviceOptions($locales);
        }

        if ($visitor->key === VisitorField::BUDGET) {
            return $this->listOptions($content, array_map(static fn (Locale $locale): string => $locale->value, $locales), self::BUDGETS);
        }

        $options = [];

        foreach ($visitor->options as $value => $label) {
            $labels = [];

            foreach ($locales as $locale) {
                $labels[$locale->value] = (string) __($label, [], $locale->value);
            }

            $options[] = new FormOption($value, $labels);
        }

        return $options;
    }

    /**
     * The catalog's active services, in the owner's order, named in every language.
     *
     * @param  list<Locale>  $locales
     * @return list<FormOption>
     */
    private function serviceOptions(array $locales): array
    {
        $names = [];
        $order = null;

        foreach ($locales as $locale) {
            foreach ($this->catalog->active($locale) as $service) {
                $names[$service->id][$locale->value] = $service->name;
            }

            $order ??= array_keys($names);
        }

        return array_map(static fn (string $id): FormOption => new FormOption($id, $names[$id]), $order ?? []);
    }

    /**
     * Options from a list of the content (the budget ranges): the first language's items
     * in its order, valued by item id (or position, before the first save gives ids),
     * labelled in every language by the item with the same id, else the same position.
     *
     * @param  array<string, array<string, mixed>>  $content
     * @param  list<string>  $codes
     * @return list<FormOption>
     */
    private function listOptions(array $content, array $codes, string $list): array
    {
        $options = [];

        foreach ($this->items($content, $codes[0] ?? '', $list) as $position => $item) {
            $id = RepeaterField::itemId($item);
            $labels = [];

            foreach ($codes as $code) {
                $label = $this->text($this->matchingItem($this->items($content, $code, $list), $id, $position)['label'] ?? null);

                if ($label !== '') {
                    $labels[$code] = $label;
                }
            }

            if ($labels !== []) {
                $options[] = new FormOption($id ?? (string) ($position + 1), $labels);
            }
        }

        return $options;
    }

    /**
     * The custom questions with a label and a known type; a choice keeps its options when it
     * has at least two. Option values are line numbers ("1", "2"…), labelled in every
     * language by the same line, else the first language's. A condition holds only while the
     * earlier question and the answer it names are there; else the question is always asked.
     *
     * @param  array<string, array<string, mixed>>  $content
     * @param  list<string>  $codes
     * @return list<FormField>
     */
    private function questions(array $content, array $codes): array
    {
        $questions = [];

        foreach (array_slice($this->items($content, $codes[0] ?? '', self::QUESTIONS), 0, QuestionsField::MAX_QUESTIONS) as $position => $item) {
            $type = is_string($item['type'] ?? null) ? FormFieldType::tryFrom($item['type']) : null;
            $id = RepeaterField::itemId($item) ?? (string) ($position + 1);

            if ($type === null || ! in_array($type, FormFieldType::questionTypes(), true)) {
                continue;
            }

            $labels = [];
            $lines = [];

            foreach ($codes as $code) {
                $match = $this->matchingItem($this->items($content, $code, self::QUESTIONS), RepeaterField::itemId($item), $position);
                $label = $this->text($match['label'] ?? null);

                if ($label !== '') {
                    $labels[$code] = $label;
                }

                $lines[$code] = QuestionsField::optionLines($match['options'] ?? null);
            }

            if ($labels === []) {
                continue;
            }

            $options = match ($type) {
                FormFieldType::Choice, FormFieldType::MultiChoice => $this->choiceOptions($lines, $codes),
                FormFieldType::YesNo => $this->yesNoOptions($codes),
                default => [],
            };

            if ($type->hasOwnOptions() && count($options) < QuestionsField::MIN_OPTIONS) {
                continue;
            }

            $key = FormSchema::questionKey($id);
            $questions[$key] = FormField::make(
                $key,
                $type,
                filter_var($item['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
                $labels,
                match ($type) {
                    FormFieldType::ShortText => ['string', 'max:200'],
                    FormFieldType::LongText => ['string', 'max:2000'],
                    FormFieldType::Date => ['date_format:Y-m-d'],
                    FormFieldType::Number => ['numeric', 'between:-999999999999,999999999999'],
                    default => [],
                },
                $options,
                inputmode: $type === FormFieldType::Number ? 'decimal' : null,
                showWhen: $this->condition($item, $questions),
            );
        }

        return array_values($questions);
    }

    /**
     * @param  array<array-key, mixed>  $item  the question as stored
     * @param  array<string, FormField>  $earlier  the questions before it, by key
     * @return array{key: string, value: string}|null
     */
    private function condition(array $item, array $earlier): ?array
    {
        $condition = ConditionField::parse($item[QuestionsField::CONDITION] ?? null);
        $key = FormSchema::questionKey($condition['question'] ?? '');

        return $condition !== null && ($earlier[$key] ?? null)?->option($condition['value']) !== null
            ? ['key' => $key, 'value' => $condition['value']]
            : null;
    }

    /**
     * @param  array<string, list<string>>  $lines  locale code => the option lines
     * @param  list<string>  $codes
     * @return list<FormOption>
     */
    private function choiceOptions(array $lines, array $codes): array
    {
        $options = [];

        foreach (array_slice($lines[$codes[0] ?? ''] ?? [], 0, QuestionsField::MAX_OPTIONS) as $position => $firstLabel) {
            $labels = [];

            foreach ($codes as $code) {
                $labels[$code] = $lines[$code][$position] ?? $firstLabel;
            }

            $options[] = new FormOption((string) ($position + 1), $labels);
        }

        return $options;
    }

    /**
     * @param  list<string>  $codes
     * @return list<FormOption>
     */
    private function yesNoOptions(array $codes): array
    {
        return array_map(static function (string $value) use ($codes): FormOption {
            $labels = [];

            foreach ($codes as $code) {
                $labels[$code] = (string) __("forms.{$value}", [], $code);
            }

            return new FormOption($value, $labels);
        }, ['yes', 'no']);
    }

    /**
     * A standard field's label in every language; the consent box is labelled with the owner's text.
     *
     * @param  array<string, array<string, mixed>>  $content
     * @param  list<string>  $codes
     * @return array<string, string>
     */
    private function standardLabels(VisitorField $visitor, array $content, array $codes): array
    {
        if ($visitor->key === VisitorField::CONSENT) {
            return $this->texts($content, $codes, 'consent_text', 'forms.consent_default');
        }

        $labels = [];

        foreach ($codes as $code) {
            $labels[$code] = (string) __($visitor->label, [], $code);
        }

        return $labels;
    }

    /**
     * A text of the content in every language: the language's own, else the first language's, else the default copy.
     *
     * @param  array<string, array<string, mixed>>  $content
     * @param  list<string>  $codes
     * @return array<string, string>
     */
    private function texts(array $content, array $codes, string $key, string $fallback): array
    {
        $firstText = $this->text($this->localeContent($content, $codes[0] ?? '')[$key] ?? null);
        $texts = [];

        foreach ($codes as $code) {
            $own = $this->text($this->localeContent($content, $code)[$key] ?? null);
            $texts[$code] = $own !== '' ? $own : ($firstText !== '' ? $firstText : (string) __($fallback, [], $code));
        }

        return $texts;
    }

    /**
     * One language's content. Stored content is JSON, so a language may hold anything.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private function localeContent(array $content, string $code): array
    {
        $values = $content[$code] ?? [];

        return is_array($values) ? $values : [];
    }

    /**
     * @param  array<string, array<string, mixed>>  $content
     * @return list<array<array-key, mixed>>
     */
    private function items(array $content, string $code, string $list): array
    {
        $items = $this->localeContent($content, $code)[$list] ?? [];

        return is_array($items) ? array_values(array_filter($items, is_array(...))) : [];
    }

    /**
     * The item with this id, else the item at this position when it has no id.
     *
     * @param  list<array<array-key, mixed>>  $items
     * @return array<array-key, mixed>
     */
    private function matchingItem(array $items, ?string $id, int $position): array
    {
        if ($id !== null) {
            foreach ($items as $item) {
                if (RepeaterField::itemId($item) === $id) {
                    return $item;
                }
            }
        }

        $item = $items[$position] ?? [];

        return $id === null || RepeaterField::itemId($item) === null ? $item : [];
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
