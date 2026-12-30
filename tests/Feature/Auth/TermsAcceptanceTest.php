<?php

declare(strict_types=1);

use App\Modules\Workspace\Models\Workspace;

beforeEach(function (): void {
    config(['legal.reviewed' => true, 'legal.version' => '2027-06']);
    $this->owner = Workspace::factory()->create()->owner;
    $this->owner->forceFill(['terms_version' => '2027-01', 'terms_accepted_at' => now()->subYear()])->save();
    $this->actingAs($this->owner);
});

it('asks for agreement to new terms, then goes on to the page that was asked for', function (): void {
    $this->get(route('services.index'))->assertRedirect(route('terms.acceptance.edit'));
    $this->get(route('terms.acceptance.edit'))->assertOk()->assertSee('2027-06');

    $this->put(route('terms.acceptance.update'), ['terms' => '1', 'version' => '2027-06'])->assertRedirect(route('services.index'));

    expect($this->owner->fresh()->terms_version)->toBe('2027-06')
        ->and($this->owner->fresh()->terms_accepted_at->isToday())->toBeTrue();
    $this->get(route('services.index'))->assertOk();
});

it('keeps the old agreement without the checkbox, or for a version that changed meanwhile', function (array $input, string $field): void {
    $this->put(route('terms.acceptance.update'), $input)->assertSessionHasErrors($field);

    expect($this->owner->fresh()->terms_version)->toBe('2027-01');
})->with([
    'not ticked' => [['version' => '2027-06'], 'terms'],
    'an older version' => [['terms' => '1', 'version' => '2027-05'], 'version'],
]);

it('lets someone who does not agree export and delete their data', function (): void {
    $this->get(route('settings.data'))->assertOk();
    $this->get(route('settings.account'))->assertOk();
});

it('lets a form that was already open be saved', function (): void {
    $this->post(route('services.store'), [])->assertSessionHasErrors();
});

it('asks nobody while the terms are drafts, nor someone who agreed to this version', function (bool $reviewed, string $version): void {
    config(['legal.reviewed' => $reviewed]);
    $this->owner->forceFill(['terms_version' => $version])->save();

    $this->get(route('dashboard'))->assertOk();
    $this->get(route('terms.acceptance.edit'))->assertRedirect(route('dashboard'));
})->with([
    'drafts' => [false, '2027-01'],
    'agreed' => [true, '2027-06'],
]);

it('sends a guest to sign in', function (): void {
    auth()->logout();

    $this->get(route('terms.acceptance.edit'))->assertRedirect(route('login'));
});
