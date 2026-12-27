<?php

declare(strict_types=1);

use App\Models\User;

it('shows the registration screen', function (): void {
    $this->withHeader('Accept-Language', 'ar')
        ->get(route('register'))
        ->assertOk()
        ->assertSeeText('أنشئ حسابك');
});

it('creates the account, signs the user in and keeps the sign-up language', function (string $acceptLanguage): void {
    $this->withHeader('Accept-Language', $acceptLanguage)
        ->post(route('register.store'), [
            'name' => 'Mona Elsayed',
            'email' => 'Mona@Example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])
        ->assertRedirect('/dashboard');

    $user = User::query()->sole();

    expect($user->email)->toBe('mona@example.com')
        ->and($user->locale)->toBe($acceptLanguage)
        ->and($user->email_verified_at)->toBeNull();

    $this->assertAuthenticatedAs($user);
})->with(['ar', 'en']);

it('rejects an email that is already registered, whatever its case', function (): void {
    User::factory()->create(['email' => 'mona@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Mona',
        'email' => 'MONA@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(1);
});

it('requires a password of at least 8 characters, typed twice', function (array $passwords): void {
    $this->post(route('register.store'), [
        'name' => 'Mona',
        'email' => 'mona@example.com',
        ...$passwords,
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
})->with([
    'too short' => [['password' => 'short', 'password_confirmation' => 'short']],
    'not confirmed' => [['password' => 'secret-password', 'password_confirmation' => 'other-password']],
]);
