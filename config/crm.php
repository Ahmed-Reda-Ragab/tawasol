<?php

declare(strict_types=1);

/*
 * The CRM (plan §6).
 */

return [

    /*
     * The region a phone number without a country code is read in
     * (01012345678 → +201012345678), as an ISO 3166-1 alpha-2 code. Egypt
     * until the workspace country is decided (D8); it then replaces this.
     */
    'phone_region' => env('CRM_PHONE_REGION', 'EG'),

    /*
     * The spam folder (P3-08). A website submission whose text holds more links than
     * max_links is held as spam. Held submissions are deleted after purge_after_days.
     */
    'spam' => [
        'max_links' => (int) env('CRM_SPAM_MAX_LINKS', 2),
        'purge_after_days' => 30,
    ],

];
