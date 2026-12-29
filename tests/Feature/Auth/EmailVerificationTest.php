<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function ownerWithEmail(bool $verified): User
{
    $owner = $verified ? User::factory() : User::factory()->unverified();

    return Workspace::factory()->for($owner, 'owner')->create()->owner;
}

function verificationUrl(User $user): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->getEmailForVerification()),
    ]);
}

it('sends the confirmation email in the sign-up language when an account is created', function (): void {
    Notification::fake();

    $this->withHeader('Accept-Language', 'ar')->post(route('register.store'), [
        'name' => 'Mona',
        'email' => 'mona@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'terms' => '1',
    ]);

    Notification::assertSentTo(
        User::query()->sole(),
        VerifyEmail::class,
        fn (VerifyEmail $notification, array $channels, User $notifiable, ?string $locale): bool => $locale === 'ar',
    );
});

it('lets owners into the dashboard before confirming, with a reminder until they do', function (bool $verified, bool $remindsThem): void {
    app()->setLocale('en');

    $response = $this->actingAs(ownerWithEmail($verified))->get(route('dashboard'))->assertOk();

    $remindsThem
        ? $response->assertSeeText(__('auth.verify.banner'))->assertSee('action="'.route('verification.send').'"', false)
        : $response->assertDontSeeText(__('auth.verify.banner'));
})->with([
    'not confirmed' => [false, true],
    'confirmed' => [true, false],
]);

it('sends a new confirmation link on request', function (): void {
    Notification::fake();
    $owner = ownerWithEmail(verified: false);

    $this->actingAs($owner)
        ->from(route('dashboard'))
        ->post(route('verification.send'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentTo($owner, VerifyEmail::class);
});

it('shows the confirmation screen with the address the link went to', function (): void {
    $owner = ownerWithEmail(verified: false);

    $this->actingAs($owner)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSeeText($owner->email);
});

it('confirms the email from the link and says so on the dashboard', function (): void {
    $owner = ownerWithEmail(verified: false);

    $this->actingAs($owner)
        ->get(verificationUrl($owner))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'email-verified');

    expect($owner->refresh()->hasVerifiedEmail())->toBeTrue();

    $this->get(route('dashboard'))->assertSeeText(__('auth.status.email-verified'));
});

it('refuses a link whose signature was tampered with', function (): void {
    $owner = ownerWithEmail(verified: false);

    $this->actingAs($owner)->get(verificationUrl($owner).'0')->assertForbidden();

    expect($owner->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('writes the confirmation email in the reader\'s language and direction', function (string $locale, string $direction, string $action): void {
    app()->setLocale($locale);
    $owner = ownerWithEmail(verified: false);

    $html = (string) (new VerifyEmail)->toMail($owner)->render();

    expect($html)->toContain('dir="'.$direction.'"', $action, 'email/verify/'.$owner->id);
})->with([
    'Arabic' => ['ar', 'rtl', 'تأكيد البريد الإلكتروني'],
    'English' => ['en', 'ltr', 'Confirm email address'],
]);
