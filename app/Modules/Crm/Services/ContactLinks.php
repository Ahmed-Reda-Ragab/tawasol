<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

/**
 * The quick actions on a lead (plan §6.2): call, WhatsApp and email links to
 * the contact. Each is null when the contact cannot be reached that way.
 */
final class ContactLinks
{
    /**
     * tel: with the E.164 number, else with the digits the visitor typed.
     */
    public static function call(?string $phoneE164, ?string $phone): ?string
    {
        $number = $phoneE164 ?? preg_replace('/[^0-9+]/', '', (string) $phone);

        return $number !== null && preg_match('/\d{5,}/', $number) === 1 ? 'tel:'.$number : null;
    }

    /**
     * A wa.me chat with the contact, greeting them in their own language.
     * wa.me needs the full international number as digits only, so a number
     * that could not be read as E.164 gets no link.
     */
    public static function whatsapp(?string $phoneE164, ?string $name, string $locale): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phoneE164);

        if ($digits === null || $digits === '') {
            return null;
        }

        $greeting = $name !== null && trim($name) !== ''
            ? __('crm.whatsapp.greeting', ['name' => trim($name)], $locale)
            : __('crm.whatsapp.greeting_unnamed', [], $locale);

        return self::whatsappText($phoneE164, $greeting);
    }

    /**
     * A wa.me chat with the contact, with this message already written (an appointment
     * confirmation, P3-16); null without an E.164 number.
     */
    public static function whatsappText(?string $phoneE164, string $text): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phoneE164);

        if ($digits === null || $digits === '') {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }

    /**
     * mailto: for a well-formed address only.
     */
    public static function email(?string $email): ?string
    {
        return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? 'mailto:'.$email : null;
    }
}
