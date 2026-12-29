<?php

declare(strict_types=1);

/*
 * Subscriptions and payments (P4-03 – P4-07, plan §9.3 – §9.4). Read only inside the Billing
 * module; other modules ask its Entitlements and Subscriptions contracts.
 *
 * config/plans.php stays the source of truth for the plan keys and what each plan includes;
 * `php artisan billing:sync-plans` copies both files into the plans, plan_features and
 * plan_prices tables (run it after every deploy that changes them).
 *
 * - plans: the order the plans are compared in, and whether owners can buy them.
 * - currencies, periods: what an owner may pay in, and for how many months.
 * - prices: PLACEHOLDERS until the founder decides (open question Q11), in minor units
 *   (piastres, cents) by plan, currency and months. A plan without prices cannot be bought.
 * - trial: the one free trial each workspace may start, on this plan, for these days.
 * - grace_days: how long a lapsed subscription keeps its plan before it expires.
 * - past_due_days: how long a failed recurring renewal waits before the grace period.
 * - reminder_days: before the end of a prepaid period, the days the owner is reminded.
 * - downgrade_days: when the plan drops without a grace period first (the trial ends, a
 *   recurring subscription the owner canceled ends, staff change the plan), how long the
 *   websites over the new limit stay published while the owner chooses which ones stay.
 * - gateway: who takes the payment. "manual" (bank transfer, InstaPay or a wallet, confirmed
 *   by staff) until the founder picks a gateway (open question Q4); "fake" is for local work
 *   and tests and refuses to run in production.
 * - receipt_prefix: receipts are numbered {prefix}-{year}-{000123}, in sequence per year.
 * - founder_discount: what `php artisan billing:migrate-beta` gives the beta workspaces when
 *   the beta ends (P4-14): the plan, free for first_period_days, then percent off every
 *   payment ordered in the next months. PLACEHOLDERS until the founder decides (Q11).
 */

return [

    'plans' => [
        'free' => ['sort' => 10, 'public' => true],
        'pro' => ['sort' => 20, 'public' => true],
        'business' => ['sort' => 30, 'public' => true],
    ],

    'currencies' => ['EGP', 'USD'],

    'periods' => [1, 3, 12],

    // PLACEHOLDER prices (Q11): the founder decides the real ones.
    'prices' => [
        'pro' => [
            'EGP' => [1 => 19900, 3 => 54900, 12 => 199000],
            'USD' => [1 => 900, 3 => 2500, 12 => 9000],
        ],
        'business' => [
            'EGP' => [1 => 49900, 3 => 139900, 12 => 499000],
            'USD' => [1 => 2400, 3 => 6600, 12 => 24000],
        ],
    ],

    'trial' => [
        'plan' => 'pro',
        'days' => 14,
    ],

    'grace_days' => 7,

    'past_due_days' => 7,

    'reminder_days' => [7, 1],

    'downgrade_days' => 7,

    'gateway' => env('BILLING_GATEWAY', 'manual'),

    'gateways' => [

        // The payment instructions the checkout shows, per method and language. PLACEHOLDERS:
        // set the real account details in the environment before taking payments.
        'manual' => [
            'methods' => [
                'bank_transfer' => [
                    'ar' => env('BILLING_BANK_TRANSFER_AR', 'حوّل المبلغ إلى حساب تواصل في البنك الأهلي المصري، رقم الحساب 0000000000000.'),
                    'en' => env('BILLING_BANK_TRANSFER_EN', 'Transfer the amount to Tawasol\'s account at the National Bank of Egypt, account number 0000000000000.'),
                ],
                'instapay' => [
                    'ar' => env('BILLING_INSTAPAY_AR', 'أرسل المبلغ عبر InstaPay إلى العنوان tawasol@instapay.'),
                    'en' => env('BILLING_INSTAPAY_EN', 'Send the amount with InstaPay to tawasol@instapay.'),
                ],
                'wallet' => [
                    'ar' => env('BILLING_WALLET_AR', 'أرسل المبلغ من محفظتك الإلكترونية إلى الرقم 01000000000.'),
                    'en' => env('BILLING_WALLET_EN', 'Send the amount from your mobile wallet to 01000000000.'),
                ],
            ],
        ],

        'fake' => [
            'secret' => env('BILLING_FAKE_SECRET', 'local-fake-gateway-secret'),
        ],

    ],

    'receipt_prefix' => 'TW',

    // PLACEHOLDER founder offer (Q11): the founder decides the real one before migrating the beta.
    'founder_discount' => [
        'plan' => env('BILLING_FOUNDER_PLAN', 'pro'),
        'percent' => (int) env('BILLING_FOUNDER_DISCOUNT_PERCENT', 30),
        'months' => (int) env('BILLING_FOUNDER_DISCOUNT_MONTHS', 12),
        'first_period_days' => (int) env('BILLING_FOUNDER_FIRST_PERIOD_DAYS', 30),
    ],

    'webhooks_per_minute' => (int) env('BILLING_WEBHOOKS_PER_MINUTE', 120),

];
