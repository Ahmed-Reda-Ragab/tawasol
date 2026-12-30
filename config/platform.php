<?php

declare(strict_types=1);

/*
 * Platform operations (Platform module).
 *
 * - support_email: where owners write to Tawasol, shown when staff suspend a website (Q6).
 *   Empty hides it.
 * - abuse_reports.keep_personal_data_months: how long after a report is closed the reporter's
 *   email, IP hash and text are kept (Q7); `abuse-reports:anonymize` clears them every day.
 * - demo_password: the password DemoSeeder gives its accounts. Empty: a random one, shown when
 *   the seeder finishes.
 */

return [

    'support_email' => env('SUPPORT_EMAIL'),

    'demo_password' => env('DEMO_PASSWORD'),

    'abuse_reports' => [
        'keep_personal_data_months' => (int) env('ABUSE_REPORTS_KEEP_MONTHS', 6),
    ],

];
