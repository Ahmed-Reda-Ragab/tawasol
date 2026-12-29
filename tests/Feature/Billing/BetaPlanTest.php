<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Support\Carbon;

/**
 * The plan name the entitlements give the workspace.
 */
function betaPlanName(Workspace $workspace): string
{
    return app(Entitlements::class)->for($workspace->toContext())->plan;
}

it('gives a beta workspace the Pro plan, and every other workspace the default plan', function (): void {
    $beta = Workspace::factory()->beta()->create();
    $plan = app(Entitlements::class)->for($beta->toContext());

    expect($plan->plan)->toBe('pro')
        ->and($plan->allows('branding.remove'))->toBeTrue()
        ->and($plan->limit('websites.max'))->toBe(3)
        ->and(betaPlanName(Workspace::factory()->create()))->toBe('free');
});

it('keeps Pro until the end of the last beta day, then falls back to the default plan', function (string $now, string $plan): void {
    config(['beta.pro_until' => '2027-06-30']);
    Carbon::setTestNow($now);

    expect(betaPlanName(Workspace::factory()->beta()->create()))->toBe($plan);
})->with([
    'before' => ['2027-06-01 09:00:00', 'pro'],
    'on the last day' => ['2027-06-30 23:59:00', 'pro'],
    'after' => ['2027-07-01 00:00:01', 'free'],
]);

it('ends the beta plan rather than extending it when the last day is not a date', function (): void {
    config(['beta.pro_until' => 'some day']);

    expect(betaPlanName(Workspace::factory()->beta()->create()))->toBe('free');
});

it('falls back to the default plan when the beta plan does not exist', function (): void {
    config(['beta.plan' => 'gold']);

    expect(betaPlanName(Workspace::factory()->beta()->create()))->toBe('free');
});
