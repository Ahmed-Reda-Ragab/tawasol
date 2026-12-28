<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;

it('presents Tawasol in the visitor\'s language with a way to sign up and sign in', function (string $locale, string $dir, string $headline): void {
    $this->withSession([SetLocale::SESSION_KEY => $locale])
        ->get(route('home'))
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false)
        ->assertSeeText($headline)
        ->assertSee('href="'.route('register').'"', false)
        ->assertSee('href="'.route('login').'"', false);
})->with([
    'Arabic' => ['ar', 'rtl', 'موقعك المهني ورسائل عملائك'],
    'English' => ['en', 'ltr', 'Your professional website and client inquiries,'],
]);

it('can be indexed and describes itself to search engines and link previews', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('name="robots"', false)
        ->assertSee('<meta name="description" content="'.e(__('welcome.meta.description', [], 'en')).'">', false)
        ->assertSee('<meta property="og:title"', false);
});

it('shows every theme a website can use', function (): void {
    $response = $this->withSession([SetLocale::SESSION_KEY => 'ar'])->get(route('home'))->assertOk();

    foreach (['minimal', 'modern', 'executive', 'vcard', 'tech'] as $theme) {
        $response->assertSeeText(__("themes.{$theme}.name", [], 'ar'));
    }
});
