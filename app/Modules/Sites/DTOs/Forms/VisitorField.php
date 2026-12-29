<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Forms;

use App\Modules\Sites\Enums\FormFieldType;

/**
 * A standard visitor field a form section can ask (plan Part B §9): its key, type, label,
 * value rules, autocomplete and inputmode, its fixed options, and whether a new section
 * shows it and requires it. The owner changes the last two per section; a locked field
 * (the name, the phone of a call-back) is always shown and required.
 *
 * Service and budget are choices whose options the form supplies (the active services
 * from the catalog, the owner's budget ranges), so they carry none here.
 */
final readonly class VisitorField
{
    public const string NAME = 'name';

    public const string PHONE = 'phone';

    public const string EMAIL = 'email';

    public const string MESSAGE = 'message';

    public const string COMPANY = 'company';

    public const string CONSENT = 'consent';

    public const string SERVICE = 'service';

    public const string BUDGET = 'budget';

    public const string TIMELINE = 'timeline';

    public const string PREFERRED_CONTACT = 'preferred_contact';

    public const string PREFERRED_DAY = 'preferred_day';

    public const string TIME_WINDOW = 'time_window';

    public const string TIME_PREFERENCE = 'time_preference';

    /** The time a visitor types when their time preference is "a specific time". */
    public const string PREFERRED_TIME = 'preferred_time';

    /** The time preference that asks for PREFERRED_TIME. */
    public const string SPECIFIC_TIME = 'specific';

    public const string NOTES = 'notes';

    /** The keys the CRM reads to find or create the contact. */
    public const array REPLY_CHANNELS = [self::PHONE, self::EMAIL];

    /**
     * Digits (Western, Arabic-Indic and Persian), spaces, +, -, ( and ). The CRM normalizes
     * the number to E.164 later, with the workspace's country as the default region.
     */
    public const string PHONE_CHARACTERS = '/^[0-9\x{0660}-\x{0669}\x{06F0}-\x{06F9} +()\-]+$/u';

    /** At least six digits among them. */
    public const string PHONE_DIGITS = '/^(?:[^0-9\x{0660}-\x{0669}\x{06F0}-\x{06F9}]*[0-9\x{0660}-\x{0669}\x{06F0}-\x{06F9}]){6}/u';

    /**
     * @param  string  $label  translation key, e.g. "forms.fields.name"
     * @param  list<string>  $rules  rules for a given value, without required or nullable
     * @param  array<string, string>  $options  fixed choices: value => translation key of the label
     */
    public function __construct(
        public string $key,
        public FormFieldType $type,
        public string $label,
        public array $rules = [],
        public ?string $autocomplete = null,
        public ?string $inputmode = null,
        public array $options = [],
        public bool $shown = true,
        public bool $required = false,
        public bool $locked = false,
    ) {}

    public static function name(): self
    {
        return new self(self::NAME, FormFieldType::ShortText, 'forms.fields.name', ['string', 'max:120'], 'name', shown: true, required: true, locked: true);
    }

    public static function phone(): self
    {
        return new self(self::PHONE, FormFieldType::Phone, 'forms.fields.phone', [
            'string',
            'min:6',
            'max:20',
            'regex:'.self::PHONE_CHARACTERS,
            'regex:'.self::PHONE_DIGITS,
        ], 'tel', 'tel');
    }

    public static function email(): self
    {
        return new self(self::EMAIL, FormFieldType::Email, 'forms.fields.email', ['string', 'email', 'max:254'], 'email', 'email');
    }

    public static function message(): self
    {
        return new self(self::MESSAGE, FormFieldType::LongText, 'forms.fields.message', ['string', 'max:2000']);
    }

    public static function company(): self
    {
        return new self(self::COMPANY, FormFieldType::ShortText, 'forms.fields.company', ['string', 'max:120'], 'organization', shown: false);
    }

    public static function consent(): self
    {
        return new self(self::CONSENT, FormFieldType::Consent, 'forms.fields.consent', shown: false);
    }

    public static function service(): self
    {
        return new self(self::SERVICE, FormFieldType::Choice, 'forms.fields.service');
    }

    public static function budget(): self
    {
        return new self(self::BUDGET, FormFieldType::Choice, 'forms.fields.budget');
    }

    public static function timeline(): self
    {
        return new self(self::TIMELINE, FormFieldType::Choice, 'forms.fields.timeline', options: self::optionKeys('timeline', ['asap', 'month', 'later']));
    }

    public static function preferredContact(): self
    {
        return new self(self::PREFERRED_CONTACT, FormFieldType::Choice, 'forms.fields.preferred_contact', options: self::optionKeys('preferred_contact', ['call', 'whatsapp', 'email', 'video', 'in_person']));
    }

    public static function preferredDay(): self
    {
        return new self(self::PREFERRED_DAY, FormFieldType::Date, 'forms.fields.preferred_day', ['date_format:Y-m-d', 'after_or_equal:today']);
    }

    public static function timeWindow(): self
    {
        return new self(self::TIME_WINDOW, FormFieldType::Choice, 'forms.fields.time_window', options: self::optionKeys('time_window', ['morning', 'afternoon', 'evening']));
    }

    /**
     * When the visitor would like the appointment (P3-16): a part of the day, or a specific time.
     */
    public static function timePreference(): self
    {
        return new self(self::TIME_PREFERENCE, FormFieldType::Choice, 'forms.fields.time_preference', options: self::optionKeys('time_preference', ['morning', 'afternoon', 'evening', self::SPECIFIC_TIME]));
    }

    /**
     * A short note for the appointment, kept encrypted with it (P3-16).
     */
    public static function notes(): self
    {
        return new self(self::NOTES, FormFieldType::LongText, 'forms.fields.notes', ['string', 'max:1000']);
    }

    /**
     * The same field, shown and required as given when a section starts.
     */
    public function withDefaults(bool $shown, bool $required): self
    {
        return new self($this->key, $this->type, $this->label, $this->rules, $this->autocomplete, $this->inputmode, $this->options, $shown, $shown && $required, $this->locked);
    }

    /**
     * The same field, always shown and required (the owner cannot turn it off).
     */
    public function locked(): self
    {
        return new self($this->key, $this->type, $this->label, $this->rules, $this->autocomplete, $this->inputmode, $this->options, true, true, true);
    }

    /**
     * The same field under another label, e.g. the message as "Details of your request".
     */
    public function labelled(string $label): self
    {
        return new self($this->key, $this->type, $label, $this->rules, $this->autocomplete, $this->inputmode, $this->options, $this->shown, $this->required, $this->locked);
    }

    /**
     * Whether the visitor picks from options the form section supplies (services, budget ranges).
     */
    public function hasSuppliedOptions(): bool
    {
        return $this->type === FormFieldType::Choice && $this->options === [];
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private static function optionKeys(string $group, array $values): array
    {
        $options = [];

        foreach ($values as $value) {
            $options[$value] = "forms.options.{$group}.{$value}";
        }

        return $options;
    }
}
