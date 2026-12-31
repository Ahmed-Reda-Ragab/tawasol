<?php

declare(strict_types=1);

/*
 * Plans and what each one includes (plan §9.2): the source of truth that
 * `php artisan billing:sync-plans` copies into the plans / plan_features tables
 * (P4-01). Entitlements read the tables and fall back to this file for a plan
 * or a key not synced yet. Prices are in config/billing.php.
 *
 * Read them only through the Billing module's Entitlements contract, never
 * with config() in a controller or view. Every plan defines the same keys:
 * features are on/off flags, limits are counts (null = unlimited).
 * Lead capture and lead storage are never limited (Principle 9).
 */

return [

    // A workspace without a current subscription is on this plan.
    'default' => 'free',

    'plans' => [

        'free' => [
            'features' => [
                'templates.premium' => false,
                'locales.multiple' => true,
                'branding.remove' => false,
                'notifications.telegram' => true,
                'forms.conditions' => false,
                'forms.files' => false,
                'crm.export' => false,
                'appointments.requests' => true,
                'booking.slots' => false,
                'custom_domain' => false,
            ],
            'limits' => [
                'websites.max' => 1,
                'websites.published.max' => 1,
                'storage.mb' => 200,
                'team.members.max' => 1,
            ],
        ],

        'pro' => [
            'features' => [
                'templates.premium' => true,
                'locales.multiple' => true,
                'branding.remove' => true,
                'notifications.telegram' => true,
                'forms.conditions' => true,
                'forms.files' => true,
                'crm.export' => true,
                'appointments.requests' => true,
                'booking.slots' => true,
                'custom_domain' => false,
            ],
            'limits' => [
                'websites.max' => 3,
                'websites.published.max' => 3,
                'storage.mb' => 2048,
                'team.members.max' => 1,
            ],
        ],

        'business' => [
            'features' => [
                'templates.premium' => true,
                'locales.multiple' => true,
                'branding.remove' => true,
                'notifications.telegram' => true,
                'forms.conditions' => true,
                'forms.files' => true,
                'crm.export' => true,
                'appointments.requests' => true,
                'booking.slots' => true,
                'custom_domain' => true,
            ],
            'limits' => [
                'websites.max' => 10,
                'websites.published.max' => 10,
                'storage.mb' => 10240,
                'team.members.max' => 3,
            ],
        ],

    ],

];
