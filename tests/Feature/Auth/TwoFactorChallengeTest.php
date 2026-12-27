<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;

/**
 * @return array{0: User, 1: string}
 */
function ownerWithTwoFactor(): array
{
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
    $owner = Workspace::factory()->for(User::factory()->state(['email' => 'mona@example.com']), 'owner')->create()->owner;
    $owner->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-one', 'recovery-two'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return [$owner, $secret];
}

function signInWithPassword(): void
{
    test()->post(route('login.store'), ['email' => 'mona@example.com', 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
}

it('asks for the code from the app after the password', function (): void {
    ownerWithTwoFactor();

    signInWithPassword();

    $this->assertGuest();
    $this->withHeader('Accept-Language', 'ar')->get(route('two-factor.login'))->assertOk()->assertSeeText('التحقق بخطوتين');
});

it('signs the user in with a valid code', function (): void {
    [$owner, $secret] = ownerWithTwoFactor();
    signInWithPassword();

    $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($owner);
});

it('refuses a wrong code and says so in the user\'s language', function (): void {
    ownerWithTwoFactor();
    signInWithPassword();

    $this->withHeader('Accept-Language', 'ar')
        ->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors(['code' => 'رمز التحقق غير صحيح.']);

    $this->assertGuest();
});

it('accepts each recovery code once', function (): void {
    [$owner] = ownerWithTwoFactor();
    signInWithPassword();

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-one'])->assertRedirect('/dashboard');

    expect($owner->refresh()->recoveryCodes())->not->toContain('recovery-one');
});
