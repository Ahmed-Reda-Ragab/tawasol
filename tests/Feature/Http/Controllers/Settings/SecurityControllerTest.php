<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use PragmaRX\Google2FA\Google2FA;

function securityOwner(string $locale = 'en'): User
{
    return Workspace::factory()->for(User::factory()->state(['locale' => $locale]), 'owner')->create()->owner;
}

function currentCode(User $user): string
{
    return (new Google2FA)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret));
}

it('asks for the password before showing the security settings', function (): void {
    $this->actingAs(securityOwner())
        ->get(route('settings.security'))
        ->assertRedirect(route('password.confirm'));
});

it('explains a wrong password in the user\'s language', function (): void {
    $this->actingAs(securityOwner('ar'))
        ->from(route('password.confirm'))
        ->post(route('password.confirm.store'), ['password' => 'not-my-password'])
        ->assertSessionHasErrors(['password' => 'كلمة المرور غير صحيحة.']);
});

it('turns on two-step verification after a code from the app, then shows the recovery codes once', function (): void {
    $owner = securityOwner();
    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post(route('two-factor.enable'));

    $this->get(route('settings.security'))
        ->assertOk()
        ->assertSee('<svg', false)
        ->assertSeeText(decrypt($owner->refresh()->two_factor_secret))
        ->assertSeeText('Off');

    $this->from(route('settings.security'))
        ->post(route('two-factor.confirm'), ['code' => currentCode($owner)])
        ->assertRedirect(route('settings.security'));

    $codes = $owner->refresh()->recoveryCodes();

    expect($owner->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->get(route('settings.security'))->assertSeeText('On')->assertSeeText($codes[0]);
    $this->get(route('settings.security'))->assertDontSeeText($codes[0]);
});

it('keeps two-step verification off when the code from the app is wrong', function (): void {
    $owner = securityOwner('ar');
    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
    $this->post(route('two-factor.enable'));

    $this->from(route('settings.security'))
        ->post(route('two-factor.confirm'), ['code' => '000000'])
        ->assertRedirect(route('settings.security'));

    $this->get(route('settings.security'))->assertSeeText('رمز التحقق غير صحيح.');
    expect($owner->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();
});

it('turns two-step verification off', function (): void {
    $owner = securityOwner();
    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
    $this->post(route('two-factor.enable'));
    $this->post(route('two-factor.confirm'), ['code' => currentCode($owner)]);

    $this->delete(route('two-factor.disable'));

    expect($owner->refresh()->two_factor_secret)->toBeNull();
    $this->get(route('settings.security'))->assertSeeText('Turn on');
});

it('tells staff they need it for the admin area', function (): void {
    $owner = securityOwner();
    $owner->forceFill(['is_staff' => true])->save();

    $this->actingAs($owner)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('settings.security'))
        ->assertSeeText(__('settings.security.staff_required', locale: 'en'));
});
