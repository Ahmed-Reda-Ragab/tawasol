<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Database\Seeders\Demo\Personas\Accountant;
use Database\Seeders\Demo\Personas\Consultant;
use Database\Seeders\Demo\Personas\Developer;
use Database\Seeders\Demo\Personas\Doctor;
use Database\Seeders\Demo\Personas\Freelancer;
use Database\Seeders\Demo\Personas\Lawyer;
use Database\Seeders\Demo\Personas\Photographer;
use Database\Seeders\Demo\Personas\Professionals;
use Database\Seeders\Demo\Personas\TechCompany;
use Illuminate\Support\Str;

/**
 * The demo accounts: one per kind of professional Tawasol is made for, together covering every
 * preset, theme, section type, plan and CRM feature. Every account signs in with password().
 */
final class DemoAccounts
{
    /** What every demo account's email ends with; .test addresses belong to nobody. */
    public const string EMAIL_DOMAIN = '@tawasol.test';

    /** Tawasol staff, for the admin area (it asks for two-step verification first). */
    public const string STAFF_EMAIL = 'admin'.self::EMAIL_DOMAIN;

    private static ?string $randomPassword = null;

    /**
     * DEMO_PASSWORD, or a random one for this run: a demo may be on a public server, and one of
     * the accounts is staff, so there is no default anyone could guess.
     */
    public static function password(): string
    {
        $chosen = config('platform.demo_password');

        return is_string($chosen) && $chosen !== '' ? $chosen : self::$randomPassword ??= Str::password(16, symbols: false);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function personas(): array
    {
        return [
            Freelancer::persona(),
            Consultant::persona(),
            Photographer::persona(),
            Developer::persona(),
            TechCompany::persona(),
            Doctor::persona(),
            Lawyer::persona(),
            Accountant::persona(),
            ...Professionals::personas(),
        ];
    }
}
