<?php

declare(strict_types=1);

use App\Support\Operations\ServerChecks;

/**
 * @return array<string, string> check name => status
 */
function serverCheckStatuses(): array
{
    return array_column(app(ServerChecks::class)->run(), 'status', 'name');
}

it('fails on settings that are unsafe or broken in production', function (): void {
    config(['app.debug' => true, 'app.url' => 'http://tawasol.test', 'session.secure' => false, 'queue.default' => 'sync', 'mail.default' => 'log']);

    expect(serverCheckStatuses())->toMatchArray([
        'APP_ENV' => 'fail', 'APP_DEBUG' => 'fail', 'APP_URL' => 'fail', 'SESSION_SECURE_COOKIE' => 'fail', 'Queue' => 'fail', 'Mail' => 'fail',
    ]);

    $this->artisan('app:check-server')->expectsOutputToContain('Not ready')->assertFailed();
});

it('passes the settings of a production server', function (): void {
    config([
        'app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://app.example.com', 'sites.address' => 'subdomain', 'sites.domain' => 'example.site',
        'session.secure' => true, 'queue.default' => 'database', 'mail.default' => 'smtp', 'platform.support_email' => 'help@example.com',
        'health.token' => 'token', 'backup.password' => 'secret',
    ]);

    $statuses = serverCheckStatuses();

    foreach (['APP_KEY', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'SITES_DOMAIN', 'Separate websites domain', 'SESSION_SECURE_COOKIE', 'Queue', 'Mail', 'SUPPORT_EMAIL', 'HEALTH_TOKEN', 'BACKUP_PASSWORD'] as $setting) {
        expect($statuses[$setting])->toBe('ok', $setting);
    }
});

it('asks for no websites domain while websites live under the app', function (): void {
    config(['sites.address' => 'path', 'app.url' => 'https://app.example.com', 'sites.domain' => 'localhost']);

    $checks = array_column(app(ServerChecks::class)->run(), null, 'name');

    expect($checks)->not->toHaveKey('SITES_DOMAIN')
        ->and($checks['SITES_ADDRESS'])->toMatchArray(['status' => 'ok', 'note' => 'https://app.example.com/website/{slug}']);
});
