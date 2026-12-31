<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * Ready-made questions an owner adds to a request form in one click, or starts with from a
 * preset (S28). Their words are in lang/{locale}/ready_forms.php; ReadyForms builds them.
 */
enum ReadyForm: string
{
    case Logo = 'logo';
    case PhotoSession = 'photo_session';
    case Video = 'video';

    /**
     * The questions in order: key => [answer type, whether an answer is required]. The form
     * itself already asks for the service, the details, the budget and the timing.
     *
     * @return array<string, array{0: FormFieldType, 1: bool}>
     */
    public function questions(): array
    {
        return match ($this) {
            self::Logo => [
                'business_name' => [FormFieldType::ShortText, true],
                'business_type' => [FormFieldType::ShortText, true],
                'style' => [FormFieldType::MultiChoice, false],
                'colors' => [FormFieldType::ShortText, false],
                'uses' => [FormFieldType::MultiChoice, false],
                'references' => [FormFieldType::File, false],
            ],
            self::PhotoSession => [
                'session' => [FormFieldType::Choice, true],
                'date' => [FormFieldType::Date, false],
                'place' => [FormFieldType::Choice, false],
                'count' => [FormFieldType::Number, false],
                'delivery' => [FormFieldType::MultiChoice, false],
                'references' => [FormFieldType::File, false],
            ],
            self::Video => [
                'kind' => [FormFieldType::Choice, true],
                'footage' => [FormFieldType::YesNo, true],
                'length' => [FormFieldType::Choice, false],
                'count' => [FormFieldType::Number, false],
                'channels' => [FormFieldType::MultiChoice, false],
                'links' => [FormFieldType::LongText, false],
            ],
        };
    }

    public function label(): string
    {
        return (string) __("ready_forms.{$this->value}.name");
    }
}
