<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;

function confirmedStaff(): User
{
    return User::factory()->staff()->withTwoFactor()->create(['locale' => 'en']);
}

it('sends guests to sign in', function (): void {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

it('does not reveal the admin area to owners', function (): void {
    $this->actingAs(Workspace::factory()->create()->owner)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.dashboard'))
        ->assertNotFound();
});

it('sends staff without two-step verification to turn it on', function (): void {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('settings.security'))
        ->assertSessionHas('error', __('admin.two_factor_required'));
});

it('asks staff for their password again before opening it', function (): void {
    $this->actingAs(confirmedStaff())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('password.confirm'));
});

it('shows staff the platform counts', function (): void {
    Workspace::factory()->count(2)->create();
    User::factory()->unverified()->create(['created_at' => now()->subDays(10)]);

    $this->actingAs(confirmedStaff())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeTextInOrder(['Users', '4', 'New users this week', '3', 'Confirmed their email', '3', 'Workspaces', '2']);
});
