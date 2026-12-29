<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Models\Contact;
use App\Support\Phone\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;

/**
 * Matches contacts to what a member typed in a search box (P3-01, P3-03). Contacts
 * are stored in plain text, so it runs in the database: the name and the normalized
 * email contain the words, or the phone number contains the digits typed (local or
 * international form, Arabic-Indic digits too) or equals their E.164 form.
 */
final class ContactSearch
{
    public const int MAX_LENGTH = 100;

    /** Fewer digits than this are not read as a phone number. */
    private const int PHONE_MIN_DIGITS = 4;

    private const array WESTERN_DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /**
     * The search as typed, trimmed and cut to MAX_LENGTH; null when empty.
     */
    public static function clean(mixed $search): ?string
    {
        $search = is_string($search) ? mb_substr(trim($search), 0, self::MAX_LENGTH) : '';

        return $search !== '' ? $search : null;
    }

    /**
     * @param  Builder<Contact>  $contacts
     * @return Builder<Contact>
     */
    public static function apply(Builder $contacts, string $search): Builder
    {
        $contains = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%';
        $digits = (string) preg_replace('/\D/', '', strtr($search, self::WESTERN_DIGITS));
        $phoneE164 = PhoneNumber::toE164($search, (string) config('crm.phone_region'));

        return $contacts->where(static function (Builder $match) use ($contains, $digits, $phoneE164): void {
            $match->whereRaw("lower(name) like ? escape '!'", [$contains])
                ->orWhereRaw("email_normalized like ? escape '!'", [$contains]);

            if (strlen($digits) >= self::PHONE_MIN_DIGITS && ltrim($digits, '0') !== '') {
                $match->orWhere('phone_e164', 'like', '%'.ltrim($digits, '0').'%');
            }

            if ($phoneE164 !== null) {
                $match->orWhere('phone_e164', $phoneE164);
            }
        });
    }
}
