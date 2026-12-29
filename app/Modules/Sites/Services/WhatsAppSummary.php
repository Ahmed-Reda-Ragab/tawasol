<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\FormFieldType;

/**
 * WhatsApp links to the owner (plan Part B §9, "after a visitor submits"): a wa.me link to
 * a phone number, and the pre-filled summary of a request the visitor can send on.
 *
 * wa.me needs the number with its country code, so only a number written in the
 * international form (+20…, 0020…) makes a link; a local number makes none.
 */
final class WhatsAppSummary
{
    /**
     * The summary of a submitted request, in the visitor's language: one opening line,
     * then "Label: answer" for every answer except the consent box.
     *
     * @param  list<array{key: string, label: string, value: string, type: string}>  $answers  FormSchema::answers()
     */
    public static function message(FormSchema $schema, array $answers, Locale $locale): string
    {
        $lines = [(string) __('forms.whatsapp.opening', [
            'form' => __("forms.whatsapp.forms.{$schema->formType}", [], $locale->value),
        ], $locale->value)];

        foreach ($answers as $answer) {
            if ($answer['type'] !== FormFieldType::Consent->value) {
                $lines[] = $answer['label'].': '.$answer['value'];
            }
        }

        return implode("\n", $lines);
    }

    /**
     * A wa.me link to the number, with the text when one is given; null for a number that
     * is not international or has too few digits.
     */
    public static function link(?string $phone, string $text = ''): ?string
    {
        $phone = trim(strtr((string) $phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]));

        if (! str_starts_with($phone, '+') && ! str_starts_with($phone, '00')) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', $phone);
        $digits = str_starts_with($phone, '00') ? substr($digits, 2) : $digits;

        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return null;
        }

        return 'https://wa.me/'.$digits.($text !== '' ? '?text='.rawurlencode($text) : '');
    }
}
