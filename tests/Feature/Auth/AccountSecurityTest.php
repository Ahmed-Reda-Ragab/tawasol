<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\AccountSecurityNotice;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

beforeEach(function (): void {
    config(['auth.timebox_duration' => 0]);
});

it('emails the user, in their language, when their password is changed', function (): void {
    Notification::fake();
    $user = User::factory()->create(['locale' => 'ar']);

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'brand-new-secret',
        'password_confirmation' => 'brand-new-secret',
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, AccountSecurityNotice::class, fn (AccountSecurityNotice $notice, array $channels, User $notifiable, ?string $locale): bool => $notice->change === AccountSecurityNotice::PASSWORD_CHANGED && $locale === 'ar');
});

it('emails the user when their password is reset with a link', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'mona@example.com']);

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => 'mona@example.com',
        'password' => 'brand-new-secret',
        'password_confirmation' => 'brand-new-secret',
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, AccountSecurityNotice::class, fn (AccountSecurityNotice $notice): bool => $notice->change === AccountSecurityNotice::PASSWORD_RESET);
});

it('tells the old address when the sign-in email changes', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'mona@example.com', 'locale' => 'ar']);

    $this->actingAs($user)->put(route('user-profile-information.update'), [
        'name' => 'Mona',
        'email' => 'mona.new@example.com',
        'locale' => 'ar',
        'timezone' => 'Africa/Cairo',
    ])->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(AccountSecurityNotice::class, fn (AccountSecurityNotice $notice, array $channels, AnonymousNotifiable $notifiable, ?string $locale): bool => $notifiable->routes['mail'] === 'mona@example.com'
        && $notice->change === AccountSecurityNotice::EMAIL_CHANGED
        && $notice->replace === ['email' => 'mona.new@example.com']
        && $locale === 'ar');
});

it('sends nothing to the old address when the email stays the same', function (): void {
    Notification::fake();
    $user = User::factory()->create(['email' => 'mona@example.com']);

    $this->actingAs($user)->put(route('user-profile-information.update'), ['name' => 'Mona Elsayed', 'email' => 'mona@example.com', 'locale' => 'en', 'timezone' => 'Africa/Cairo']);

    Notification::assertNothingSent();
});

it('emails the user when two-step verification is turned on or off', function (string $event, string $change): void {
    Notification::fake();
    $user = User::factory()->create();

    event(new $event($user));

    Notification::assertSentTo($user, AccountSecurityNotice::class, fn (AccountSecurityNotice $notice): bool => $notice->change === $change);
})->with([
    'on' => [TwoFactorAuthenticationConfirmed::class, AccountSecurityNotice::TWO_FACTOR_ENABLED],
    'off' => [TwoFactorAuthenticationDisabled::class, AccountSecurityNotice::TWO_FACTOR_DISABLED],
]);

it('writes the notice in the reader\'s language, with a way back if it was not them', function (string $locale, string $subject): void {
    app()->setLocale($locale);
    $mail = (new AccountSecurityNotice(AccountSecurityNotice::EMAIL_CHANGED, ['email' => 'mona.new@example.com']))->toMail(User::factory()->create());

    expect($mail->subject)->toBe($subject)
        ->and((string) $mail->render())->toContain('mona.new@example.com')->toContain(e(route('password.request')));
})->with([
    'Arabic' => ['ar', 'تم تغيير بريد تسجيل الدخول'],
    'English' => ['en', 'Your sign-in email was changed'],
]);

it('accepts passwords up to 128 characters and refuses longer ones', function (int $length, bool $accepted): void {
    $password = substr(str_repeat('a1-b2', 30), 0, $length);

    $response = $this->post(route('register.store'), ['name' => 'Mona', 'email' => 'mona@example.com', 'password' => $password, 'password_confirmation' => $password, 'terms' => '1']);

    $accepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('password');
})->with([
    '128 characters' => [128, true],
    '129 characters' => [129, false],
]);

it('keeps a remembered sign-in for 30 days at most', function (): void {
    $this->freezeTime();
    User::factory()->create(['email' => 'mona@example.com']);

    $response = $this->post(route('login.store'), ['email' => 'mona@example.com', 'password' => 'password', 'remember' => 'on']);
    $cookie = collect($response->headers->getCookies())->first(fn ($cookie): bool => $cookie->getName() === Auth::guard('web')->getRecallerName());

    expect($cookie)->not->toBeNull()
        ->and($cookie->getExpiresTime())->toBe(now()->addDays(30)->getTimestamp());
});

it('tells the browser to clear what it cached for the app on sign-out', function (): void {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect('/')
        ->assertHeader('Clear-Site-Data', '"cache", "storage"');
});

it('lets the user show the password they type, and hide it again', function (): void {
    $html = (string) $this->blade('<x-ui.input type="password" name="password" />');

    expect($html)->toContain('data-password-toggle')
        ->toContain('aria-controls="password"')
        ->toContain('x-bind:type="revealed ? \'text\' : \'password\'"')
        ->toContain(__('ui.show_password'))
        ->and((string) $this->blade('<x-ui.input type="email" name="email" />'))->not->toContain('data-password-toggle');
});
