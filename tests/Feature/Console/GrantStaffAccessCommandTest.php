<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('makes an account staff from the command line', function (): void {
    $user = User::factory()->create(['email' => 'ops@example.com']);

    $this->artisan('staff:grant', ['email' => 'OPS@example.com'])
        ->expectsOutputToContain('ops@example.com is now staff')
        ->assertSuccessful();

    expect($user->refresh()->is_staff)->toBeTrue();
});

it('takes staff access away', function (): void {
    $user = User::factory()->staff()->create(['email' => 'ops@example.com']);

    $this->artisan('staff:grant', ['email' => 'ops@example.com', '--revoke' => true])->assertSuccessful();

    expect($user->refresh()->is_staff)->toBeFalse();
});

it('fails for an email no account uses', function (): void {
    $this->artisan('staff:grant', ['email' => 'nobody@example.com'])
        ->expectsOutputToContain('No account uses nobody@example.com.')
        ->assertFailed();
});

it('opens the admin gate to staff only', function (): void {
    expect(Gate::forUser(User::factory()->staff()->create())->allows('access-admin'))->toBeTrue()
        ->and(Gate::forUser(User::factory()->create())->allows('access-admin'))->toBeFalse();
});

it('never lets a form make someone staff', function (): void {
    expect((new User)->isFillable('is_staff'))->toBeFalse();
});
