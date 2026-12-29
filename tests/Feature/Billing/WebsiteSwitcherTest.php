<?php

declare(strict_types=1);

use App\Modules\Billing\Models\Subscription;
use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\CurrentWebsite;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
});

/**
 * @template TResult
 *
 * @param  Closure(): TResult  $make
 * @return TResult
 */
function insideSwitcherWorkspace(Workspace $workspace, Closure $make): mixed
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), $make);
}

/**
 * The id of the website the switcher marks as the current one.
 *
 * @param  TestResponse<Response>  $response
 */
function switcherCurrentId(TestResponse $response): ?string
{
    return preg_match('/value="([^"]+)"\s+aria-current="true"/', (string) $response->getContent(), $match) === 1 ? $match[1] : null;
}

it('lists the workspace\'s websites and opens the most recently changed one first', function (): void {
    $workspace = Workspace::factory()->create();
    [, $beta] = insideSwitcherWorkspace($workspace, fn (): array => [
        Website::factory()->create(['name' => 'Alpha', 'updated_at' => Carbon::now()->subDay()]),
        Website::factory()->create(['name' => 'Beta']),
    ]);
    insideSwitcherWorkspace(Workspace::factory()->create(), fn (): Website => Website::factory()->create(['name' => 'Elsewhere']));

    $response = $this->actingAs($workspace->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-website-switcher', false)
        ->assertSeeText(['Alpha', 'Beta'])
        ->assertDontSeeText('Elsewhere');

    expect(switcherCurrentId($response))->toBe($beta->id);
});

it('switches to the chosen website, remembers it, and opens its page', function (): void {
    $workspace = Workspace::factory()->create();
    [$alpha] = insideSwitcherWorkspace($workspace, fn (): array => [
        Website::factory()->create(['name' => 'Alpha', 'updated_at' => Carbon::now()->subDay()]),
        Website::factory()->create(['name' => 'Beta']),
        Subscription::factory()->create(),
    ]);

    $this->actingAs($workspace->owner)
        ->put(route('websites.current.update'), ['website' => $alpha->id])
        ->assertRedirect(route('websites.show', $alpha))
        ->assertSessionHas(CurrentWebsite::SESSION_KEY.'.'.$workspace->id, $alpha->id);

    expect(switcherCurrentId($this->get(route('dashboard'))->assertOk()))->toBe($alpha->id);
});

it('remembers the last website page the owner opened', function (): void {
    $workspace = Workspace::factory()->create();
    [$alpha] = insideSwitcherWorkspace($workspace, fn (): array => [
        Website::factory()->create(['name' => 'Alpha', 'updated_at' => Carbon::now()->subDay()]),
        Website::factory()->create(['name' => 'Beta']),
        Subscription::factory()->create(),
    ]);

    $this->actingAs($workspace->owner)->get(route('websites.show', $alpha))->assertOk();

    expect(switcherCurrentId($this->get(route('dashboard'))->assertOk()))->toBe($alpha->id);
});

it('does not switch to another workspace\'s website', function (): void {
    workspaceIsolation(fn (): Website => Website::factory()->create())
        ->update(fn (): string => route('websites.current.update'), fn (Website $website): array => ['website' => $website->id])
        ->assert();
});

it('answers 404 for a website that does not exist', function (): void {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->put(route('websites.current.update'), ['website' => '01JZZZZZZZZZZZZZZZZZZZZZZZ'])
        ->assertNotFound();
});

it('offers another website while the plan allows it, and the plans once it does not', function (): void {
    $workspace = Workspace::factory()->create();
    insideSwitcherWorkspace($workspace, fn (): Website => Website::factory()->create(['name' => 'Alpha']));

    $this->actingAs($workspace->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-switcher-upgrade', false)
        ->assertSeeText(__('websites.switcher.upgrade'))
        ->assertDontSeeText(__('websites.switcher.create'));

    insideSwitcherWorkspace($workspace, fn (): Subscription => Subscription::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText(__('websites.switcher.create'))
        ->assertDontSee('data-switcher-upgrade', false);
});

it('offers the first website to a workspace without one', function (): void {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText(__('websites.switcher.create_first'));
});

it('tells the owner in the wizard that every website shares the profile and services', function (): void {
    $workspace = Workspace::factory()->create(['default_locale' => 'ar']);

    $this->actingAs($workspace->owner)->get(route('onboarding.index'));
    $this->put(route('onboarding.update', OnboardingStep::Language), ['languages' => 'ar_en'])->assertSessionHasNoErrors();
    $this->put(route('onboarding.update', OnboardingStep::Preset), ['preset' => 'consultant'])->assertSessionHasNoErrors();

    $this->get(route('onboarding.show', 'profile'))
        ->assertOk()
        ->assertSee('data-shared-profile', false)
        ->assertSeeText(__('onboarding.steps.profile.shared'));
});
