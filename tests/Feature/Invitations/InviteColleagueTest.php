<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Contracts\PlanCredits;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\PlanCredit;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Invitations\Mail\InviteRewardMail;
use App\Modules\Invitations\Models\InvitedColleague;
use App\Modules\Invitations\Services\InviteLinks;
use App\Modules\Platform\Models\WaitlistEntry;
use App\Modules\Sites\Events\WebsitePublished;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    config(['beta.mode' => 'open']);
    Mail::fake();
    $this->inviter = Workspace::factory()->create();
    $this->code = inviteIn($this->inviter, static fn (): string => app(InviteLinks::class)->current()->code);
});

function inviteIn(Workspace $workspace, Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs($workspace->refresh()->toContext(), $callback);
}

/**
 * Signs a colleague up through the link and returns their workspace.
 */
function inviteColleague(string $code, string $email = 'colleague@example.com'): Workspace
{
    test()->post(route('register.store'), [
        'name' => 'Colleague', 'email' => $email, 'terms' => '1', 'colleague' => $code,
        'password' => 'Str0ng-passw0rd-here!', 'password_confirmation' => 'Str0ng-passw0rd-here!',
    ])->assertSessionHasNoErrors();
    auth()->logout();

    return Workspace::query()->where('owner_id', User::query()->where('email', $email)->sole()->id)->sole();
}

function invitePublish(Workspace $workspace): void
{
    WebsitePublished::dispatch('01JWEBSITE0000000000000000', $workspace->id, 1, $workspace->owner_id);
}

function invitePlan(Workspace $workspace): string
{
    return app(Entitlements::class)->for($workspace->refresh()->toContext())->plan;
}

it('takes a visitor from the link to the sign-up form with the code, without a cookie for it', function (): void {
    $this->get(route('home', ['ref' => 'invite', 'code' => $this->code]))
        ->assertRedirect(route('register', ['colleague' => $this->code]))
        ->assertSessionMissing('colleague');
    $this->get(route('register', ['colleague' => $this->code]))
        ->assertSee('name="colleague" value="'.$this->code.'"', false)
        ->assertSee($this->inviter->owner->name);
    $this->get(route('home', ['ref' => 'invite', 'code' => 'unknown123']))->assertRedirect(route('home'));
    $this->get(route('register', ['colleague' => 'unknown123']))->assertDontSee('data-invited', false);
});

it('gives both 14 days of Pro once, when the colleague has a confirmed email and publishes', function (): void {
    $colleague = inviteColleague($this->code);

    invitePublish($colleague);
    expect(Subscription::withoutWorkspaceScope()->exists())->toBeFalse();

    $colleague->owner->markEmailAsVerified();
    invitePublish($colleague);
    invitePublish($colleague);

    foreach ([$colleague, $this->inviter] as $workspace) {
        $subscription = Subscription::withoutWorkspaceScope()->where('workspace_id', $workspace->id)->sole();
        expect(invitePlan($workspace))->toBe('pro')
            ->and((int) round(now()->diffInDays($subscription->current_period_end)))->toBe(14);
    }
    Mail::assertQueued(InviteRewardMail::class, 2);
});

it('ignores people who invite themselves under a variant of their email', function (): void {
    $this->inviter->owner->forceFill(['email' => 'sara.mansour@gmail.com'])->save();

    inviteColleague($this->code, 'saramansour+two@gmail.com');

    expect(InvitedColleague::query()->exists())->toBeFalse();
});

it('stops rewarding the inviter at the yearly limit, not the colleague', function (): void {
    config(['invitations.max_rewards_per_year' => 1]);

    foreach (['one@example.com', 'two@example.com'] as $email) {
        $colleague = inviteColleague($this->code, $email);
        $colleague->owner->markEmailAsVerified();
        invitePublish($colleague);
        expect(invitePlan($colleague))->toBe('pro');
    }

    expect(PlanCredit::withoutWorkspaceScope()->where('workspace_id', $this->inviter->id)->count())->toBe(1);
});

it('adds the days to a running prepaid period or trial on the same plan', function (string $state): void {
    $subscription = inviteIn($this->inviter, static fn (): Subscription => Subscription::factory()->create([
        'plan_id' => Plan::query()->where('key', 'pro')->sole()->id,
        'status' => $state,
        'billing_mode' => 'prepaid',
        'current_period_end' => now()->addDays(5)->startOfSecond(),
        'trial_ends_at' => $state === 'trialing' ? now()->addDays(5)->startOfSecond() : null,
    ]));

    expect(app(PlanCredits::class)->give($this->inviter->id, 14, 'invite', 'a'))->toBeTrue()
        ->and(app(PlanCredits::class)->give($this->inviter->id, 14, 'invite', 'a'))->toBeTrue();

    $fresh = Subscription::withoutWorkspaceScope()->sole();
    expect($fresh->current_period_end->equalTo($subscription->current_period_end->addDays(14)))->toBeTrue()
        ->and($state !== 'trialing' || $fresh->trial_ends_at->equalTo($fresh->current_period_end))->toBeTrue();
})->with(['active', 'trialing']);

it('keeps the days on another plan and starts them once it ends', function (): void {
    inviteIn($this->inviter, static fn (): Subscription => Subscription::factory()->create([
        'plan_id' => Plan::query()->where('key', 'business')->sole()->id,
        'status' => 'canceled',
        'billing_mode' => 'prepaid',
        'current_period_end' => now()->addDays(3),
    ]));
    $credits = app(PlanCredits::class);

    expect($credits->give($this->inviter->id, 14, 'invite', 'a'))->toBeFalse()
        ->and($credits->keptDays($this->inviter->id))->toBe(14);

    $this->travel(4)->days();
    $this->artisan('billing:advance')->assertSuccessful();

    expect(invitePlan($this->inviter))->toBe('pro')
        ->and($credits->keptDays($this->inviter->id))->toBe(0);
});

it('keeps a beta workspace\'s days until its founder offer has been given', function (): void {
    config(['beta.plan' => 'pro', 'beta.pro_until' => now()->addDay()->toDateString()]);
    $this->inviter->forceFill(['beta_joined_at' => now()])->save();

    expect(app(PlanCredits::class)->give($this->inviter->id, 14, 'invite', 'a'))->toBeFalse();

    $this->travel(5)->days();
    $this->artisan('billing:advance')->assertSuccessful();

    expect(app(PlanCredits::class)->keptDays($this->inviter->id))->toBe(14);
});

it('does not open a closed sign-up, and keeps the link through the waitlist', function (): void {
    config(['beta.mode' => 'waitlist']);

    $this->get(route('register', ['colleague' => $this->code]))
        ->assertSee(route('waitlist.store'), false)
        ->assertSee('name="colleague" value="'.$this->code.'"', false);
    $this->post(route('waitlist.store'), ['name' => 'Nour', 'email' => 'nour@example.com', 'profession' => 'Designer', 'colleague' => $this->code])->assertRedirect();

    expect(WaitlistEntry::query()->sole()->colleague_code)->toBe($this->code);
});

it('shows the owner their own link and counts, never who joined', function (): void {
    inviteColleague($this->code);

    $this->actingAs($this->inviter->owner)->get(route('invites.index'))
        ->assertOk()
        ->assertSee($this->code)
        ->assertDontSee('colleague@example.com');
    expect(ProductEvent::query()->where('name', 'referral.visit')->exists())->toBeFalse();
});
