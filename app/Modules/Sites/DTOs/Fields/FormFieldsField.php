<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

use App\Modules\Sites\DTOs\Forms\VisitorField;
use Closure;

/**
 * Which standard visitor fields a form section shows and requires (plan Part B §9),
 * entered once for every language. Stored as
 * ['name' => ['shown' => true, 'required' => true], 'phone' => [...], ...], one entry per
 * field the form type offers; a field the value lacks keeps its default.
 *
 * Locked fields (the name, a call-back's phone) are always shown and required, whatever
 * is posted. The phone or the email must stay shown and required, so the owner can
 * always reply; a value without either is refused with a message that says why.
 */
final readonly class FormFieldsField extends Field
{
    /**
     * @param  list<VisitorField>  $visitorFields  the standard fields the form type offers, in their order
     */
    public function __construct(string $key, string $label, public array $visitorFields, ?string $hint = null)
    {
        parent::__construct($key, $label, false, $hint);
    }

    public function type(): string
    {
        return 'form_fields';
    }

    public function translatable(): bool
    {
        return false;
    }

    public function valueRules(): array
    {
        return [
            'array',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! $this->keepsReplyChannel($this->sanitize($value))) {
                    $fail('editor.form_fields.reply_channel')->translate();
                }
            },
        ];
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            "{$this->key}.*" => ['array'],
            "{$this->key}.*.shown" => ['nullable', 'boolean'],
            "{$this->key}.*.required" => ['nullable', 'boolean'],
        ];
    }

    /**
     * Every offered field with its two flags: posted values where given, the defaults
     * otherwise. A hidden field is never required, and a locked one is always both.
     *
     * @return array<string, array{shown: bool, required: bool}>
     */
    public function sanitize(mixed $value): array
    {
        $posted = is_array($value) ? $value : [];
        $clean = [];

        foreach ($this->visitorFields as $field) {
            if ($field->locked) {
                $clean[$field->key] = ['shown' => true, 'required' => true];

                continue;
            }

            $row = is_array($posted[$field->key] ?? null) ? $posted[$field->key] : [];
            $shown = array_key_exists('shown', $row) ? filter_var($row['shown'], FILTER_VALIDATE_BOOLEAN) : $field->shown;
            $required = array_key_exists('required', $row) ? filter_var($row['required'], FILTER_VALIDATE_BOOLEAN) : $field->required;

            $clean[$field->key] = ['shown' => $shown, 'required' => $shown && $required];
        }

        return $clean;
    }

    /**
     * The flags a new section starts with.
     *
     * @return array<string, array{shown: bool, required: bool}>
     */
    public function defaults(): array
    {
        return $this->sanitize([]);
    }

    /**
     * Whether the phone or the email is shown and required (or the form offers neither).
     *
     * @param  array<string, array{shown: bool, required: bool}>  $settings
     */
    public function keepsReplyChannel(array $settings): bool
    {
        $offered = array_intersect(VisitorField::REPLY_CHANNELS, array_keys($settings));

        if ($offered === []) {
            return true;
        }

        foreach ($offered as $key) {
            if ($settings[$key]['shown'] && $settings[$key]['required']) {
                return true;
            }
        }

        return false;
    }
}
