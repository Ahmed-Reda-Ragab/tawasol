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
