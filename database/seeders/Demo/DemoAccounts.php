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
use Database\Seeders\Demo\Personas\TechCompany;

/**
 * The demo accounts: one per kind of professional Tawasol is made for, together covering every
 * preset, theme, section type, plan and CRM feature. Every account signs in with PASSWORD.
 */
final class DemoAccounts
{
    /** The demo accounts' password; they live only on development and demo machines. */
    public const string PASSWORD = 'password';

    /** Tawasol staff, for the admin area (it asks for two-step verification first). */
    public const string STAFF_EMAIL = 'admin@tawasol.test';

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
        ];
    }
}
