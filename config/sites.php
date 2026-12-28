<?php

declare(strict_types=1);

/*
 * Public websites (plan §5.9, ADR-004). A published website lives at
 * {slug}.{domain}: locally http://{slug}.localhost:8000, since browsers resolve
 * *.localhost to 127.0.0.1. On a server, SITES_DOMAIN is the separate
 * registrable domain the founder picks (open question Q3).
 */

return [

    'domain' => env('SITES_DOMAIN', 'localhost'),

    /*
     * Addresses nobody may take: our own hosts, technical names and brand terms.
     * Checked on top of the slug format (3–40 of a–z, 0–9 and single hyphens).
     */
    'reserved_slugs' => [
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

];
