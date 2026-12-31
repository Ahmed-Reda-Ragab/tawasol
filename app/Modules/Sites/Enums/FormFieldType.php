<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * What a visitor answers in one input of a form section (plan §6.2, D16). The value is
 * stored in the form schema and travels with each answer to the CRM as its "type".
 */
enum FormFieldType: string
{
    /** One line of text: a name, a company, a short custom answer. */
    case ShortText = 'short_text';

    /** Several lines of text: a message, details, a long custom answer. */
    case LongText = 'long_text';

    case Email = 'email';

    /** Checked loosely here; the CRM normalizes it to E.164. */
    case Phone = 'phone';

    /** One option from a list (a service, a budget range, a time window, a custom choice). */
    case Choice = 'choice';

    /** Any number of options from a list, sent as a list (S26). */
    case MultiChoice = 'multi_choice';

    /** A number, in Western or Arabic digits (S26). */
    case Number = 'number';

    /** A calendar day, Y-m-d. */
    case Date = 'date';

    /** A time of day, H:i (the appointment's specific time). */
    case Time = 'time';

    case YesNo = 'yes_no';

    /** Photos or PDFs, up to a number and size (S27, config sites.forms.files). */
    case File = 'file';

    /** The consent checkbox, labelled with the owner's text. */
    case Consent = 'consent';

    /**
     * The types an owner can give a custom question, in the order the editor offers them.
     *
     * @return list<self>
     */
    public static function questionTypes(): array
    {
        return [self::ShortText, self::LongText, self::Number, self::Choice, self::MultiChoice, self::Date, self::YesNo, self::File];
    }

    /**
     * Whether the visitor picks from options (the schema lists them, and only they are accepted).
     */
    public function hasOptions(): bool
    {
        return $this->hasOwnOptions() || $this === self::YesNo;
    }

    /**
     * Whether the owner writes the options of such a question.
     */
    public function hasOwnOptions(): bool
    {
        return $this === self::Choice || $this === self::MultiChoice;
    }
}
