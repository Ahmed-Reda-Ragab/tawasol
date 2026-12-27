<?php

declare(strict_types=1);

it('shows every shared component in the visitor language and direction', function (string $locale, string $direction, string $title, string $sampleError): void {
    $this->withHeader('Accept-Language', $locale)
        ->get(route('ui-kit'))
        ->assertOk()
        ->assertSee('lang="'.$locale.'" dir="'.$direction.'"', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSeeText($title)
        ->assertSeeText($sampleError)
        ->assertSee('<dialog', false)
        ->assertSee('role="tablist"', false)
        ->assertSee('<table', false);
})->with([
    'Arabic' => ['ar', 'rtl', 'مكونات الواجهة', 'يجب أن يكون البريد الإلكتروني بريدًا إلكترونيًا صحيحًا.'],
    'English' => ['en', 'ltr', 'UI kit', 'The email address field must be a valid email address.'],
]);

it('pages through the sample leads and comes back to the table', function (): void {
    $this->withHeader('Accept-Language', 'en')
        ->get(route('ui-kit', ['page' => 2]))
        ->assertOk()
        ->assertSeeText('Showing 6 to 10 of 23')
        ->assertSee('href="'.route('ui-kit', ['page' => 3]).'#table"', false);
});

it('does not exist outside local machines and tests', function (string $environment): void {
    app()->detectEnvironment(fn (): string => $environment);

    $this->get(route('ui-kit'))->assertNotFound();
})->with(['production', 'staging']);
