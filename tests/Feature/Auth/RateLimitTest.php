<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    // Laravel pads every sign-in attempt to 200 ms against timing attacks; these tests make dozens.
    config(['auth.timebox_duration' => 0]);
});

it('pauses sign-in for an account after five wrong passwords, even with the right one', function (): void {
    $this->freezeTime();
    User::factory()->create(['email' => 'mona@example.com']);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => 'mona@example.com', 'password' => 'wrong-password']);
    }

    $this->withHeader('Accept-Language', 'en')
        ->post(route('login.store'), ['email' => 'mona@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.throttle', ['seconds' => 60], 'en')]);

    $this->assertGuest();
});

it('limits how many sign-in attempts one IP can make across accounts', function (): void {
    foreach (range(1, 20) as $attempt) {
        $this->post(route('login.store'), ['email' => "person{$attempt}@example.com", 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), ['email' => 'person21@example.com', 'password' => 'wrong-password'])
        ->assertTooManyRequests();
});

it('limits sign-ups from one IP and explains why in the visitor\'s language', function (string $acceptLanguage): void {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('register.store'), ['email' => 'not-an-email'])->assertSessionHasErrors();
    }

    $this->withHeader('Accept-Language', $acceptLanguage)
        ->post(route('register.store'), ['email' => 'not-an-email'])
        ->assertTooManyRequests()
        ->assertSeeText(__('errors.429.title', locale: $acceptLanguage));
})->with(['ar', 'en']);

it('limits reset emails from one IP so inboxes cannot be flooded', function (): void {
    Notification::fake();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('password.email'), ['email' => "person{$attempt}@example.com"])->assertRedirect();
    }

    $this->post(route('password.email'), ['email' => 'person6@example.com'])->assertTooManyRequests();
});

it('limits guesses of the current password when changing it, per account', function (): void {
    config(['security.rate_limits.account_security' => 3]);
    $user = User::factory()->create();
    $guess = ['current_password' => 'wrong-password', 'password' => 'brand-new-secret', 'password_confirmation' => 'brand-new-secret'];

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($user)->put(route('user-password.update'), $guess)->assertSessionHasErrors('current_password');
    }

    $this->actingAs($user)->put(route('user-password.update'), $guess)->assertTooManyRequests();
    $this->actingAs(User::factory()->create())->put(route('user-password.update'), $guess)->assertSessionHasErrors('current_password');
});

it('limits email changes per account, so verification emails cannot be flooded', function (): void {
    config(['security.rate_limits.account_security' => 2]);
    $user = User::factory()->create(['email' => 'mona@example.com']);

    foreach (['mona.one@example.com', 'mona.two@example.com'] as $email) {
        $this->actingAs($user)->put(route('user-profile-information.update'), ['name' => 'Mona', 'email' => $email, 'locale' => 'en']);
    }

    $this->actingAs($user)
        ->put(route('user-profile-information.update'), ['name' => 'Mona', 'email' => 'mona.three@example.com', 'locale' => 'en'])
        ->assertTooManyRequests();
});

it('puts a per-IP ceiling on the public pages and the language switch', function (string $method, string $path): void {
    config(['security.rate_limits.public_pages' => 2]);

    foreach (range(1, 2) as $attempt) {
        expect($this->call($method, $path)->getStatusCode())->not->toBe(429);
    }

    $this->withHeader('Accept-Language', 'en')
        ->call($method, $path)
        ->assertTooManyRequests();
})->with([
    'home' => ['GET', '/'],
    'pricing' => ['GET', '/pricing'],
    'help' => ['GET', '/help?q=website'],
    'help article' => ['GET', '/help/getting-started'],
    'legal page' => ['GET', '/legal/terms'],
    'abuse report form' => ['GET', '/report/some-site'],
    'language switch' => ['POST', '/locale'],
]);
