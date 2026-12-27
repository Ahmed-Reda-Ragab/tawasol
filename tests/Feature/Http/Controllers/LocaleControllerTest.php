<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware('web')->get('/_test/locale', fn (): string => app()->getLocale());
});

it('remembers the picked language and returns to the previous page', function (): void {
    $this->from('/_test/locale')
        ->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect('/_test/locale')
        ->assertSessionHas(SetLocale::SESSION_KEY, 'en');

    $this->get('/_test/locale')->assertContent('en');
});

it('rejects a language the product does not support', function (): void {
    $this->withHeader('Accept-Language', 'ar-EG')
        ->from('/_test/locale')
        ->post(route('locale.update'), ['locale' => 'fr'])
        ->assertRedirect('/_test/locale')
        ->assertSessionHasErrors(['locale' => 'قيمة اللغة المختارة غير صالحة.'])
        ->assertSessionMissing(SetLocale::SESSION_KEY);
});

it('requires a language', function (string $acceptLanguage, string $message): void {
    $this->withHeader('Accept-Language', $acceptLanguage)
        ->post(route('locale.update'))
        ->assertSessionHasErrors(['locale' => $message]);
})->with([
    'in Arabic' => ['ar-EG', 'حقل اللغة مطلوب.'],
    'in English' => ['en-US', 'The language field is required.'],
]);
