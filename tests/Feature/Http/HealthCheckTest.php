<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    config(['health.token' => 'health-token-for-tests', 'health.disk_min_free_mb' => 0]);
});

it('is off until a token is configured', function (): void {
    config(['health.token' => '']);

    $this->getJson('/health')->assertNotFound();
});

it('refuses a request without the right token', function (array $headers, string $query): void {
    $this->withHeaders($headers)->getJson('/health'.$query)->assertForbidden();
})->with([
    'no token' => [[], ''],
    'a wrong bearer token' => [['Authorization' => 'Bearer wrong'], ''],
    'a wrong query token' => [[], '?token=wrong'],
    'a token array' => [[], '?token[]=health-token-for-tests'],
]);

it('reports every check as passing, with the token as a bearer or in the query', function (array $headers, string $query): void {
    $response = $this->withHeaders($headers)->getJson('/health'.$query)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('checks.database.ok', true)
        ->assertJsonPath('checks.cache.ok', true)
        ->assertJsonPath('checks.queue.ok', true)
        ->assertJsonPath('checks.disk.ok', true);

    expect($response->headers->getCookies())->toBeEmpty();
})->with([
    'bearer' => [['Authorization' => 'Bearer health-token-for-tests'], ''],
    'query' => [[], '?token=health-token-for-tests'],
]);

it('fails when a queued job has waited too long', function (): void {
    config(['queue.default' => 'database', 'health.queue_max_age' => 600]);
    DB::table('jobs')->insert([
        'queue' => 'media',
        'payload' => '{}',
        'attempts' => 0,
        'reserved_at' => null,
        'available_at' => now()->subMinutes(15)->getTimestamp(),
        'created_at' => now()->subMinutes(15)->getTimestamp(),
    ]);

    $this->withToken('health-token-for-tests')->getJson('/health')
        ->assertServiceUnavailable()
        ->assertJsonPath('status', 'failing')
        ->assertJsonPath('checks.queue.ok', false)
        ->assertJsonPath('checks.queue.pending', 1)
        ->assertJsonPath('checks.database.ok', true);
});

it('passes while the backlog is young', function (): void {
    config(['queue.default' => 'database']);
    DB::table('jobs')->insert([
        'queue' => 'default',
        'payload' => '{}',
        'attempts' => 0,
        'reserved_at' => null,
        'available_at' => now()->subMinute()->getTimestamp(),
        'created_at' => now()->subMinute()->getTimestamp(),
    ]);

    $this->withToken('health-token-for-tests')->getJson('/health')
        ->assertOk()
        ->assertJsonPath('checks.queue.pending', 1);
});

it('fails for an hour after a job failed for good', function (int $minutesAgo, int $status, bool $ok): void {
    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => '{}',
        'exception' => 'secret details',
        'failed_at' => now()->subMinutes($minutesAgo),
    ]);

    $this->withToken('health-token-for-tests')->getJson('/health')
        ->assertStatus($status)
        ->assertJsonPath('checks.failed_jobs.ok', $ok)
        ->assertDontSee('secret details');
})->with([
    'just now' => [1, 503, false],
    'long ago' => [61, 200, true],
]);

it('fails when the disk is nearly full', function (): void {
    config(['health.disk_min_free_mb' => PHP_INT_MAX >> 21]);

    $this->withToken('health-token-for-tests')->getJson('/health')
        ->assertServiceUnavailable()
        ->assertJsonPath('checks.disk.ok', false);
});

it('fails without leaking the error when the database is down', function (): void {
    $connection = config('database.default');
    config([
        'database.connections.health-broken' => ['driver' => 'sqlite', 'database' => storage_path('framework/testing/no-such-dir/missing.sqlite'), 'prefix' => ''],
        'database.default' => 'health-broken',
    ]);

    try {
        $response = $this->withToken('health-token-for-tests')->getJson('/health');
    } finally {
        config(['database.default' => $connection]);
    }

    $response->assertServiceUnavailable()
        ->assertJsonPath('checks.database', ['ok' => false])
        ->assertDontSee('missing.sqlite');
});
