<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    config(['app.debug' => false]);

    Route::middleware('web')->get('/_test/abort/{status}', function (int $status): never {
        abort($status);
    })->whereNumber('status');

    Route::middleware('web')->get('/_test/crash', function (): never {
        throw new RuntimeException('Secret database password in the message');
    });
});

it('draws each error page in the visitor\'s language and direction', function (int $status, string $locale, string $direction): void {
    $this->withHeader('Accept-Language', $locale)
        ->get('/_test/abort/'.$status)
        ->assertStatus($status)
        ->assertSee('<html lang="'.$locale.'" dir="'.$direction.'"', false)
        ->assertSee('data-error-page="'.$status.'"', false)
        ->assertSeeText(__('errors.'.$status.'.title', locale: $locale))
        ->assertSeeText(__('errors.'.$status.'.message', locale: $locale))
        ->assertSee('data-legal-links', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
})->with([403, 404, 410, 419, 429, 500, 503])->with([
    'Arabic' => ['ar', 'rtl'],
    'English' => ['en', 'ltr'],
]);

it('shows a crash as the 500 page without the exception\'s message', function (): void {
    $this->withHeader('Accept-Language', 'en')
        ->get('/_test/crash')
        ->assertStatus(500)
        ->assertSeeText(__('errors.500.title', locale: 'en'))
        ->assertDontSeeText('Secret database password');
});

it('answers an unknown address with the 404 page in the browser\'s language, without a session', function (string $locale): void {
    $response = $this->withHeader('Accept-Language', $locale)
        ->get('/no-such-page')
        ->assertNotFound()
        ->assertSeeText(__('errors.404.title', locale: $locale))
        ->assertSee(e(route('legal.show', 'privacy')), false);

    expect($response->headers->getCookies())->toBeEmpty();
})->with(['ar', 'en']);

it('uses the signed-in user\'s language on a page that reached the dashboard', function (): void {
    $this->actingAs(User::factory()->create(['locale' => 'en']))
        ->withHeader('Accept-Language', 'ar')
        ->get('/_test/abort/403')
        ->assertForbidden()
        ->assertSeeText(__('errors.403.title', locale: 'en'));
});

it('shows the maintenance page in the browser\'s language', function (): void {
    $this->app->instance(MaintenanceMode::class, new class implements MaintenanceMode
    {
        public function activate(array $payload): void {}

        public function deactivate(): void {}

        public function active(): bool
        {
            return true;
        }

        public function data(): array
        {
            return [];
        }
    });

    $this->withHeader('Accept-Language', 'en')
        ->get('/login')
        ->assertStatus(503)
        ->assertSeeText(__('errors.503.title', locale: 'en'));
});
