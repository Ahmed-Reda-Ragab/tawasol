<?php

declare(strict_types=1);

/*
 * Public websites (plan §5.9, ADR-004). Where a published website lives depends on SITES_ADDRESS:
 *
 * - "path" (today, one domain for everything): {APP_URL}/{slug}, locally
 *   http://localhost:8000/{slug}.
 * - "subdomain" (once the websites have a domain of their own, open question Q3):
 *   {slug}.{SITES_DOMAIN}, locally http://{slug}.localhost:8000, since browsers resolve
 *   *.localhost to 127.0.0.1.
 *
 * After changing it, run php artisan optimize: the routes and pages are cached.
 */

return [

    'address' => env('SITES_ADDRESS', 'path'),

    'domain' => env('SITES_DOMAIN', 'localhost'),

    /*
     * Addresses nobody may take: our own hosts, technical names and brand terms.
     * Checked on top of the slug format (3–40 of a–z, 0–9 and single hyphens).
     *
     * Websites at {APP_URL}/{slug} share the root with the app, so the first part of every app
     * page and every folder in public/ must be here too (ReservedSlugsTest checks it), with the
     * names later pages are likely to need: a website that already has one would be hidden by it.
     */
    'reserved_slugs' => [
        'appointments', 'contacts', 'exports', 'feedback', 'forgot-password', 'health', 'leads', 'locale', 'notes',
        'onboarding', 'pricing', 'profile', 'report', 'reset-password', 'services', 'spam', 'spam-blocks', 'tags',
        'telegram', 'two-factor-challenge', 'ui-kit', 'user', 'waitlist', 'website', 'websites', 'themes',
        'about', 'about-us', 'careers', 'checkout', 'contact', 'contact-us', 'cookies', 'examples', 'explore', 'faq',
        'features', 'forms', 'home', 'index', 'invite', 'invites', 'jobs', 'join', 'news', 'notifications', 'partners',
        'plans', 'press', 'search', 'sitemap', 'subscribe', 'team', 'teams', 'templates', 'users', 'webhook', 'webhooks',
        'directory', 'quote', 'quotes', 'ref', 'review', 'reviews',
        'css', 'fonts', 'horizon', 'livewire', 'public', 'pulse', 'telescope', 'vendor',
        'www', 'app', 'api', 'admin', 'administrator', 'root', 'mail', 'email', 'smtp', 'imap', 'pop', 'ftp',
        'static', 'assets', 'cdn', 'media', 'img', 'images', 'files', 'storage', 'build',
        'help', 'support', 'status', 'blog', 'docs', 'billing', 'pay', 'payments', 'account', 'accounts',
        'login', 'logout', 'signin', 'signup', 'register', 'auth', 'oauth', 'sso', 'dashboard', 'settings',
        'staging', 'dev', 'test', 'demo', 'beta', 'preview', 'localhost', 'ns1', 'ns2', 'mx',
        'security', 'abuse', 'postmaster', 'webmaster', 'hostmaster', 'legal', 'privacy', 'terms',
        'tawasol', 'tawasul', 'twasol',
    ],

    /*
     * Rendered public pages are kept in the cache store for this many seconds. The key
     * holds the published version and the workspace content_version, so a publish or a
     * profile or catalog change is seen at once (plan §5.9).
     */
    'cache' => [
        'store' => env('SITES_CACHE_STORE'),
        'ttl' => (int) env('SITES_CACHE_TTL', 600),
    ],

    /*
     * The forms on public websites (P1-11, plan §6.2) and the WhatsApp clicks (P1-44).
     *
     * - token: every form carries a token signed with the app key for the website, the
     *   section and the time the page was served. A form sent sooner than min_seconds is
     *   kept as spam; a token older than max_age seconds asks the visitor to send again.
     * - rate limits: per visitor (a hash of the IP) and per website, each a number of
     *   requests per minute or per hour.
     * - max_bytes: a bigger request body is refused with 413 before anything else runs.
     * - result_ttl: how long the outcome of a form sent without JavaScript waits, in the
     *   cache, for the page the visitor is sent back to.
     */
    'forms' => [
        'token' => [
            'min_seconds' => (int) env('SITES_FORM_MIN_SECONDS', 3),
            'max_age' => (int) env('SITES_FORM_TOKEN_MAX_AGE', 86400),
        ],
        'limits' => [
            'visitor_per_minute' => (int) env('SITES_FORM_VISITOR_PER_MINUTE', 6),
            'visitor_per_hour' => (int) env('SITES_FORM_VISITOR_PER_HOUR', 30),
            'website_per_hour' => (int) env('SITES_FORM_WEBSITE_PER_HOUR', 200),
        ],
        'max_bytes' => (int) env('SITES_FORM_MAX_BYTES', 32768),

        // A form with files (S27): the whole request, below PHP's post_max_size (13M), and
        // what each file question takes. The type is checked in the file's content too.
        'max_upload_bytes' => (int) env('SITES_FORM_MAX_UPLOAD_BYTES', 12 * 1024 * 1024),
        'files' => [
            'max_count' => 5,
            'max_kb' => 5120,
            'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        ],
        'result_ttl' => 600,
    ],

    'clicks' => [
        'visitor_per_minute' => (int) env('SITES_CLICK_VISITOR_PER_MINUTE', 20),
        'website_per_hour' => (int) env('SITES_CLICK_WEBSITE_PER_HOUR', 1000),
        'max_bytes' => 2048,
    ],

];
