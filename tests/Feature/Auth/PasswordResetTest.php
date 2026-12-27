<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('shows the forgot-password screen in the visitor\'s language', function (string $acceptLanguage, string $title): void {
    $this->withHeader('Accept-Language', $acceptLanguage)
        ->get(route('password.request'))
        ->assertOk()
        ->assertSeeText($title);
})->with([
    'Arabic' => ['ar', 'استعادة كلمة المرور'],
    'English' => ['en', 'Reset your password'],
]);

it('emails a reset link in the user\'s own language', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'mona@example.com', 'locale' => 'ar']);

    $this->withHeader('Accept-Language', 'en')
        ->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'mona@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', __('passwords.sent'))
        ->assertSessionHasNoErrors();

    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        fn (ResetPassword $notification, array $channels, User $notifiable, ?string $locale): bool => $locale === 'ar',
    );
});

it('answers an unknown email exactly like a known one', function (): void {
    Notification::fake();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'nobody@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', __('passwords.sent'))
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

it('writes the reset email in the reader\'s language and direction', function (string $locale, string $direction, string $action): void {
    $user = User::factory()->create(['email' => 'mona@example.com']);

    app()->setLocale($locale);

    $html = (string) (new ResetPassword('reset-token'))->toMail($user)->render();

    expect($html)->toContain('dir="'.$direction.'"', $action)
        ->toContain(e(route('password.reset', ['token' => 'reset-token', 'email' => 'mona@example.com'])));
})->with([
    'Arabic' => ['ar', 'rtl', 'اختر كلمة مرور جديدة'],
    'English' => ['en', 'ltr', 'Choose a new password'],
]);

it('shows the reset screen with the email from the link', function (): void {
    $this->get(route('password.reset', ['token' => 'reset-token', 'email' => 'mona@example.com']))
        ->assertOk()
        ->assertSee('name="token" value="reset-token"', false)
        ->assertSee('value="mona@example.com"', false);
});

it('sets the new password and sends the user to sign in', function (): void {
    $user = User::factory()->create(['email' => 'mona@example.com']);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'mona@example.com',
        'password' => 'brand-new-secret',
        'password_confirmation' => 'brand-new-secret',
    ])->assertRedirect(route('login'))->assertSessionHas('status', __('passwords.reset'));

    expect(Hash::check('brand-new-secret', $user->refresh()->password))->toBeTrue();
});

it('refuses an invalid or used reset link', function (): void {
    $user = User::factory()->create(['email' => 'mona@example.com']);

    $this->post(route('password.update'), [
        'token' => 'not-a-real-token',
        'email' => 'mona@example.com',
        'password' => 'brand-new-secret',
        'password_confirmation' => 'brand-new-secret',
    ])->assertSessionHasErrors(['email' => __('passwords.token')]);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});
