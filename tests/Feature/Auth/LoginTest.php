<?php

declare(strict_types=1);

use App\Models\User;

it('shows the sign-in screen in the visitor\'s language', function (string $acceptLanguage, string $title): void {
    $this->withHeader('Accept-Language', $acceptLanguage)
        ->get(route('login'))
        ->assertOk()
        ->assertSeeText($title);
})->with([
    'Arabic' => ['ar', 'تسجيل الدخول إلى حسابك'],
    'English' => ['en', 'Sign in to your account'],
]);

it('signs the user in and sends them to the dashboard', function (): void {
    $user = User::factory()->create(['email' => 'mona@example.com']);

    $this->post(route('login.store'), ['email' => 'mona@example.com', 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('accepts the email in any letter case', function (): void {
    $user = User::factory()->create(['email' => 'mona@example.com']);

    $this->post(route('login.store'), ['email' => 'Mona@Example.COM', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password with a translated message', function (): void {
    User::factory()->create(['email' => 'mona@example.com']);

    $this->withHeader('Accept-Language', 'ar')
        ->from(route('login'))
        ->post(route('login.store'), ['email' => 'mona@example.com', 'password' => 'wrong-password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);

    $this->assertGuest();
});

it('signs the user out', function (): void {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});
