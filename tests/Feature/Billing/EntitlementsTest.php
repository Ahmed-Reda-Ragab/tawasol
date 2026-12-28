<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\DTOs\WorkspacePlan;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Tests\Fixtures\Tenancy\Note;

function planOf(?Workspace $workspace = null): WorkspacePlan
{
    return app(Entitlements::class)->for(($workspace ?? Workspace::factory()->create())->toContext());
}

it('puts every workspace on the free plan for now', function (): void {
    $plan = planOf();

    expect($plan->plan)->toBe('free')
        ->and($plan->allows('locales.multiple'))->toBeTrue()
        ->and($plan->allows('appointments.requests'))->toBeTrue()
        ->and($plan->allows('branding.remove'))->toBeFalse()
        ->and($plan->allows('custom_domain'))->toBeFalse()
        ->and($plan->limit('websites.max'))->toBe(1);
});

it('counts what is left from the owning module\'s meter, never below zero', function (int $used, int $remaining): void {
    $workspace = Workspace::factory()->create();
    app(Entitlements::class)->meterUsing(
        'websites.max',
        fn (WorkspaceContext $measured): int => $measured->id === $workspace->id ? $used : 99,
    );

    expect(planOf($workspace)->remaining('websites.max'))->toBe($remaining);
})->with([
    'none used' => [0, 1],
    'limit reached' => [1, 0],
    'over the limit after a downgrade' => [3, 0],
]);

it('runs the meter inside the workspace being checked, then restores the current one', function (): void {
    $measured = Workspace::factory()->create();
    $other = Workspace::factory()->create();
    app(CurrentWorkspace::class)->runAs($measured->toContext(), fn (): Note => Note::query()->create(['body' => 'one']));
    app(Entitlements::class)->meterUsing('websites.max', fn (WorkspaceContext $workspace): int => Note::query()->count());

    expect(planOf($measured)->remaining('websites.max'))->toBe(0);

    enterWorkspace($other);

    expect(planOf($measured)->remaining('websites.max'))->toBe(0)
        ->and(app(CurrentWorkspace::class)->id())->toBe($other->id);
});

it('treats a null limit as unlimited', function (): void {
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'websites.max' => null]]);

    expect(planOf()->limit('websites.max'))->toBeNull()
        ->and(planOf()->remaining('websites.max'))->toBeNull();
});

it('refuses keys the plans do not define, so a typo cannot allow or deny silently', function (Closure $ask): void {
    $ask(planOf());
})->throws(InvalidArgumentException::class)->with([
    'feature' => [fn ($plan) => $plan->allows('branding.removed')],
    'limit' => [fn ($plan) => $plan->limit('websites')],
    'limit asked as a feature' => [fn ($plan) => $plan->allows('websites.max')],
]);

it('says which meter is missing when a limit has none yet', function (): void {
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'reports.max' => 5]]);

    planOf()->remaining('reports.max');
})->throws(LogicException::class, 'No usage meter for plan limit [reports.max]');

it('defines the same features and limits in every plan', function (): void {
    $plans = config('plans.plans');
    $shape = fn (array $plan): array => [array_keys($plan['features']), array_keys($plan['limits'])];

    expect(array_key_exists(config('plans.default'), $plans))->toBeTrue();

    foreach ($plans as $name => $plan) {
        expect($shape($plan))->toBe($shape($plans['free']), "Plan [{$name}] differs from the free plan.");
    }
});
