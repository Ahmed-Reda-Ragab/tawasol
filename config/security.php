<?php

declare(strict_types=1);

/*
 * HTTP security headers (P4-13, App\Http\Middleware\SecurityHeaders). Public websites set
 * their own stricter set (Sites\Http\Middleware\ServePublicSite): a header already on the
 * response is never replaced. See docks-plan/ops/asvs-l1.md for the reasoning.
 *
 * - hsts: Strict-Transport-Security, sent only on HTTPS requests. include_subdomains also
 *   covers every subdomain of the host, so turn it on only once all of them serve HTTPS.
 * - csp.enabled: the dashboard's Content-Security-Policy. Off while Vite's dev server runs.
 * - csp.report_only: send it as Content-Security-Policy-Report-Only instead, so a page the
 *   policy would break keeps working while the browser console reports it (launch week).
 * - csp.form_action: extra origins forms may post or redirect to, comma-separated, such as
 *   a payment gateway's hosted checkout (Q4). Each must be a full https:// origin.
 * - permissions_policy: browser features no page of the app uses.
 * - passwords.uncompromised: refuse a new password that appears in a known data breach
 *   (Have I Been Pwned's range API: only the first 5 characters of the password's SHA-1
 *   leave the server). On by default in production; if the API cannot be reached the
 *   password is accepted.
 * - rate_limits: requests per minute, per IP for public pages (the marketing pages, help,
 *   legal, pricing, the language switch, the abuse report form) and per user for account
 *   security changes (password, email, two-step verification). See docks-plan/ops/rate-limits.md.
 */

return [

    'hsts' => [
        'max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        'include_subdomains' => (bool) env('SECURITY_HSTS_SUBDOMAINS', false),
    ],

    'csp' => [
        'enabled' => (bool) env('SECURITY_CSP', true),
        'report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),
        'form_action' => array_values(array_filter(array_map('trim', explode(',', (string) env('SECURITY_CSP_FORM_ACTION', ''))))),
    ],

    'passwords' => [
        'uncompromised' => (bool) env('SECURITY_PASSWORD_BREACH_CHECK', env('APP_ENV') === 'production'),
    ],

    'rate_limits' => [
        'public_pages' => (int) env('RATE_LIMIT_PUBLIC_PAGES', 120),
        'account_security' => (int) env('RATE_LIMIT_ACCOUNT_SECURITY', 10),
    ],

    'permissions_policy' => 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=(), browsing-topics=()',

];
