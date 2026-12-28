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

];
