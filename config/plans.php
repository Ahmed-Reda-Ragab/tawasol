<?php

declare(strict_types=1);

/*
 * Plans and what each one includes (plan §9.2). Phase 0 keeps them here;
 * Phase 4 moves them to the plans / plan_features tables with subscriptions.
 *
 * Read them only through the Billing module's Entitlements contract, never
 * with config() in a controller or view. Every plan defines the same keys:
 * features are on/off flags, limits are counts (null = unlimited).
 * Lead capture and lead storage are never limited (Principle 9).
 */

return [

    // Every workspace is on this plan until subscriptions exist (P4).
    'default' => 'free',

    'plans' => [

        'free' => [
            'features' => [
                'templates.premium' => false,
                'locales.multiple' => true,
                'branding.remove' => false,
                'notifications.telegram' => true,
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
