<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function accountOwner(array $attributes = []): User
{
    return Workspace::factory()
        ->for(User::factory()->state(['name' => 'Mona', 'email' => 'mona@example.com', 'locale' => 'en', ...$attributes]), 'owner')
        ->create(['timezone' => 'Africa/Cairo'])
        ->owner;
}

/**
 * @return array{name: string, email: string, locale: string, timezone: string}
 */
function accountDetails(array $changes = []): array
{
    return ['name' => 'Mona', 'email' => 'mona@example.com', 'locale' => 'en', 'timezone' => 'Africa/Cairo', ...$changes];
}

it('shows the account settings with the saved details', function (): void {
    $this->actingAs(accountOwner(['timezone' => 'Asia/Riyadh']))
        ->get(route('settings.account'))
        ->assertOk()
        ->assertSee('value="Mona"', false)
        ->assertSee('value="mona@example.com"', false)
        ->assertSee('<option value="Asia/Riyadh" selected>', false)
        ->assertSee('<option value="en" selected>', false);
});

it('suggests the workspace time zone until the user picks one', function (): void {
    $this->actingAs(accountOwner(['timezone' => null]))
        ->get(route('settings.account'))
        ->assertSee('<option value="Africa/Cairo" selected>', false);
});

it('keeps guests out of account settings', function (): void {
    $this->get(route('settings.account'))->assertRedirect(route('login'));
});

it('saves the details and shows the dashboard in the chosen language', function (): void {
    $owner = accountOwner();

    $this->actingAs($owner)
        ->from(route('settings.account'))
        ->put(route('user-profile-information.update'), accountDetails(['name' => 'Mona Elsayed', 'locale' => 'ar', 'timezone' => 'Asia/Dubai']))
        ->assertRedirect(route('settings.account'))
        ->assertSessionHasNoErrors();

    expect($owner->refresh()->only(['name', 'locale', 'timezone']))
        ->toBe(['name' => 'Mona Elsayed', 'locale' => 'ar', 'timezone' => 'Asia/Dubai']);

    $this->get(route('settings.account'))->assertSeeText('حسابك')->assertSeeText('تم حفظ إعدادات حسابك.');
});

it('asks the user to confirm a new email address, and only a new one', function (string $email, bool $needsConfirming): void {
    Notification::fake();
    $owner = accountOwner();

    $this->actingAs($owner)->put(route('user-profile-information.update'), accountDetails(['email' => $email]));

    expect($owner->refresh()->hasVerifiedEmail())->toBe(! $needsConfirming);
    $needsConfirming
        ? Notification::assertSentTo($owner, VerifyEmail::class)
        : Notification::assertNothingSent();
})->with([
    'new address' => ['mona.new@example.com', true],
    'same address, other case' => [' Mona@Example.com ', false],
]);

it('rejects invalid account details and saves nothing', function (array $changes, string $field): void {
    User::factory()->create(['email' => 'taken@example.com']);
    $owner = accountOwner();

    $this->actingAs($owner)
        ->put(route('user-profile-information.update'), accountDetails($changes))
        ->assertSessionHasErrors($field);

    expect($owner->refresh()->only(['email', 'locale', 'timezone']))
        ->toBe(['email' => 'mona@example.com', 'locale' => 'en', 'timezone' => null]);
})->with([
    'email of another account' => [['email' => 'taken@example.com'], 'email'],
    'unsupported language' => [['locale' => 'fr'], 'locale'],
    'unknown time zone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
    'missing name' => [['name' => ''], 'name'],
]);

it('changes the password only with the current one', function (string $currentPassword, bool $changes): void {
    $owner = accountOwner();

    $response = $this->actingAs($owner)->put(route('user-password.update'), [
        'current_password' => $currentPassword,
        'password' => 'brand-new-secret',
        'password_confirmation' => 'brand-new-secret',
    ]);

    $changes
        ? $response->assertSessionHas('status', 'password-updated')
        : $response->assertSessionHasErrors('current_password');

    expect(Hash::check('brand-new-secret', $owner->refresh()->password))->toBe($changes);
})->with([
    'right current password' => ['password', true],
    'wrong current password' => ['not-my-password', false],
]);

it('saves the language picked in the switcher to the signed-in user', function (): void {
    $owner = accountOwner(['locale' => 'en']);

    $this->actingAs($owner)->post(route('locale.update'), ['locale' => 'ar']);

    expect($owner->refresh()->locale)->toBe('ar');

    $this->get(route('dashboard'))->assertSee('dir="rtl"', false);
});
