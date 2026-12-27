<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware('web')->get('/_test/locale', fn (): string => app()->getLocale());
});

it('uses Arabic when the browser sends no language preference', function (): void {
    // Test requests send "en-us" by default (Symfony), so blank it out.
    $this->withHeader('Accept-Language', '')
        ->get('/_test/locale')
        ->assertContent('ar');
});

it('uses the browser language when it is supported', function (string $acceptLanguage, string $expected): void {
    $this->withHeader('Accept-Language', $acceptLanguage)
        ->get('/_test/locale')
        ->assertContent($expected);
})->with([
    'English with region' => ['en-US,en;q=0.9', 'en'],
    'Arabic with region' => ['ar-EG,ar;q=0.9,en;q=0.8', 'ar'],
    'first supported in preference order' => ['fr-FR,fr;q=0.9,en;q=0.8,ar;q=0.5', 'en'],
]);

it('falls back to Arabic when the browser only prefers unsupported languages', function (): void {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9,de;q=0.8')
        ->get('/_test/locale')
        ->assertContent('ar');
});

it('prefers the language picked in the switcher over the browser', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'ar'])
        ->withHeader('Accept-Language', 'en-US,en;q=0.9')
        ->get('/_test/locale')
        ->assertContent('ar');
});

it('ignores an unsupported language stored in the session', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'fr'])
        ->withHeader('Accept-Language', 'en-US,en;q=0.9')
        ->get('/_test/locale')
        ->assertContent('en');
});

it('prefers the signed-in user\'s language over the switcher and the browser', function (): void {
    $user = new class extends User implements HasLocalePreference
    {
        public function preferredLocale(): string
        {
            return 'en';
        }
    };

    $this->actingAs($user)
        ->withSession([SetLocale::SESSION_KEY => 'ar'])
        ->withHeader('Accept-Language', 'ar-EG')
        ->get('/_test/locale')
        ->assertContent('en');
});
