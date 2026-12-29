<?php

declare(strict_types=1);

use App\Modules\Crm\Actions\ChangeLeadStatus;
use App\Modules\Crm\Contracts\FollowUps;
use App\Modules\Crm\DTOs\FollowUpDue;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Events\LeadFollowUpDue;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\EloquentFollowUps;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['name' => 'Sara Owner', 'timezone' => 'Asia/Riyadh'])->save();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A lead of the current workspace for a contact with the given name.
 */
function followUpsLead(string $name, ?CarbonImmutable $at = null, LeadStatus $status = LeadStatus::New): Lead
{
    return Lead::factory()->withStatus($status)->create([
        'contact_id' => Contact::factory()->create(['name' => $name])->id,
        'next_follow_up_at' => $at,
    ]);
}

it('sets a quick pick at 9:00 on the right day in the owner\'s time zone', function (string $pick, string $expected): void {
    // 22:30 in UTC is already 01:30 on 30 December in Riyadh.
    $this->travelTo(CarbonImmutable::parse('2026-12-29 22:30:00', 'UTC'));
    $lead = followUpsLead('Omar Client');

    $this->put(route('leads.follow-up.update', $lead), ['pick' => $pick])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.follow_up.saved'));

    $lead->refresh();
    expect($lead->next_follow_up_at?->utc()->toDateTimeString())->toBe($expected)
        ->and($lead->follow_up_reminded_at)->toBeNull();

    $activity = CrmActivity::query()->where('type', ActivityType::FollowUpChanged)->sole();
    expect($activity->actor_id)->toBe($this->workspace->owner->id)
        ->and($activity->payload)->toEqual(['at' => CarbonImmutable::parse($expected, 'UTC')->toIso8601String(), 'from' => null]);
})->with([
    'tomorrow' => ['tomorrow', '2026-12-31 06:00:00'],
    'in three days' => ['three_days', '2027-01-02 06:00:00'],
    'next week' => ['next_week', '2027-01-06 06:00:00'],
]);

it('uses the workspace time zone when the owner has none', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-29 22:30:00', 'UTC'));
    $this->workspace->owner->forceFill(['timezone' => null])->save();
    $this->workspace->update(['timezone' => 'Asia/Dubai']);
    enterWorkspace($this->workspace->refresh());
    $lead = followUpsLead('Omar Client');

    $this->put(route('leads.follow-up.update', $lead), ['pick' => 'tomorrow'])->assertRedirect();

    expect($lead->refresh()->next_follow_up_at?->utc()->toDateTimeString())->toBe('2026-12-31 05:00:00');
});

it('sets a custom day and time read in the owner\'s time zone', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00:00', 'UTC'));
    $lead = followUpsLead('Omar Client');

    $this->put(route('leads.follow-up.update', $lead), ['pick' => 'custom', 'at' => '2027-01-05T14:30'])->assertRedirect(route('leads.show', $lead));

    expect($lead->refresh()->next_follow_up_at?->utc()->toDateTimeString())->toBe('2027-01-05 11:30:00');

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('value="2027-01-05T14:30"', false)
        ->assertSeeText('Sara Owner set a follow-up')
        ->assertSeeText('Asia/Riyadh');
});

it('refuses a custom time that is not a later day and time within two years', function (?string $at): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-29 22:30:00', 'UTC'));
    $lead = followUpsLead('Omar Client');

    $this->put(route('leads.follow-up.update', $lead), ['pick' => 'custom', 'at' => $at])->assertInvalid(['at']);

    expect($lead->refresh()->next_follow_up_at)->toBeNull();
})->with([
    'missing' => [null],
    'earlier today in Riyadh' => ['2026-12-30T01:00'],
    'more than two years away' => ['2029-01-01T09:00'],
    'a day that does not exist' => ['2027-02-30T09:00'],
    'not a time' => ['tomorrow'],
]);

it('refuses a pick it does not know', function (): void {
    $lead = followUpsLead('Omar Client');

    $this->put(route('leads.follow-up.update', $lead), ['pick' => 'yesterday'])->assertInvalid(['pick']);
});

it('clears a follow-up and shows it in the timeline', function (): void {
    $lead = followUpsLead('Omar Client', CarbonImmutable::now()->addDay());

    $this->delete(route('leads.follow-up.destroy', $lead))
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.follow_up.cleared'));

    expect($lead->refresh()->next_follow_up_at)->toBeNull();
    $this->get(route('leads.show', $lead))->assertSeeText('Sara Owner cleared the follow-up')->assertSeeText(__('crm.follow_up.none'));
});

it('gives a closed lead no follow-up', function (): void {
    $lead = followUpsLead('Omar Client', status: LeadStatus::Won);

    $this->put(route('leads.follow-up.update', $lead), ['pick' => 'tomorrow'])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHasErrors(['pick' => __('crm.follow_up.closed')]);

    expect($lead->refresh()->next_follow_up_at)->toBeNull();
    $this->get(route('leads.show', $lead))->assertSeeText(__('crm.follow_up.closed'))->assertDontSee(route('leads.follow-up.update', $lead));
});

it('clears the follow-up when the lead is won or lost', function (LeadStatus $status): void {
    $lead = followUpsLead('Omar Client', CarbonImmutable::now()->subHour());
    $lead->forceFill(['follow_up_reminded_at' => now()])->save();

    app(ChangeLeadStatus::class)->handle($lead, $status, $this->workspace->owner);

    expect($lead->refresh())->next_follow_up_at->toBeNull()->follow_up_reminded_at->toBeNull();
})->with([LeadStatus::Won, LeadStatus::Lost]);

it('lists the follow-ups due later today and the overdue ones in the owner\'s time zone', function (): void {
    // 20:00 in UTC is 23:00 in Riyadh: today there ends at 20:59:59 UTC.
    $this->travelTo(CarbonImmutable::parse('2026-12-29 20:00:00', 'UTC'));
    followUpsLead('Overdue Omar', CarbonImmutable::parse('2026-12-29 19:00:00', 'UTC'));
    followUpsLead('Tonight Tamer', CarbonImmutable::parse('2026-12-29 20:30:00', 'UTC'));
    followUpsLead('Tomorrow Tarek', CarbonImmutable::parse('2026-12-29 21:30:00', 'UTC'));
    followUpsLead('Closed Karim', CarbonImmutable::parse('2026-12-29 19:00:00', 'UTC'), LeadStatus::Lost);
    followUpsLead('Plain Pola');

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSee('href="'.route('leads.index', ['due' => 'today']).'"', false)
        ->assertSee('data-lead-follow-up="overdue"', false)
        ->assertViewHas('followUpCounts', ['today' => 1, 'overdue' => 1]);

    $this->get(route('leads.index', ['due' => 'today']))
        ->assertOk()
        ->assertSeeText('Tonight Tamer')
        ->assertDontSeeText('Overdue Omar')
        ->assertDontSeeText('Tomorrow Tarek')
        ->assertDontSeeText('Plain Pola');

    $this->get(route('leads.index', ['due' => 'overdue', 'status' => 'all']))
        ->assertOk()
        ->assertSeeText('Overdue Omar')
        ->assertDontSeeText('Closed Karim')
        ->assertDontSeeText('Tonight Tamer');
});

it('gives the dashboard the follow-ups due by the end of the owner\'s day', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-29 20:00:00', 'UTC'));
    $overdue = followUpsLead('Overdue Omar', CarbonImmutable::parse('2026-12-29 19:00:00', 'UTC'));
    $tonight = followUpsLead('Tonight Tamer', CarbonImmutable::parse('2026-12-29 20:30:00', 'UTC'));
    followUpsLead('Tomorrow Tarek', CarbonImmutable::parse('2026-12-29 21:30:00', 'UTC'));
    followUpsLead('Closed Karim', CarbonImmutable::parse('2026-12-29 19:00:00', 'UTC'), LeadStatus::Won);
    app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Lead => followUpsLead('Elsewhere Eman', CarbonImmutable::parse('2026-12-29 19:00:00', 'UTC')));

    $followUps = app(FollowUps::class);

    expect($followUps)->toBeInstanceOf(EloquentFollowUps::class)
        ->and($followUps->dueCount())->toBe(2)
        ->and($followUps->due())->toEqual([
            new FollowUpDue($overdue->id, 'Overdue Omar', CarbonImmutable::parse('2026-12-29 19:00:00', 'UTC'), true),
            new FollowUpDue($tonight->id, 'Tonight Tamer', CarbonImmutable::parse('2026-12-29 20:30:00', 'UTC'), false),
        ])
        ->and($followUps->due(1))->toHaveCount(1);
});

it('raises a reminder once per lead and follow-up time, across workspaces', function (): void {
    Event::fake([LeadFollowUpDue::class]);
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00:00', 'UTC'));
    $due = followUpsLead('Due Dina', CarbonImmutable::parse('2026-12-29 09:55:00', 'UTC'));
    followUpsLead('Later Laila', CarbonImmutable::parse('2026-12-29 10:05:00', 'UTC'));
    followUpsLead('Closed Karim', CarbonImmutable::parse('2026-12-29 09:00:00', 'UTC'), LeadStatus::Won);
    $elsewhere = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Lead => followUpsLead('Elsewhere Eman', CarbonImmutable::parse('2026-12-29 09:00:00', 'UTC')));
    app(CurrentWorkspace::class)->forget();

    $this->artisan('crm:follow-ups-due')->assertSuccessful();
    $this->artisan('crm:follow-ups-due')->assertSuccessful();

    Event::assertDispatchedTimes(LeadFollowUpDue::class, 2);
    Event::assertDispatched(LeadFollowUpDue::class, fn (LeadFollowUpDue $event): bool => $event->leadId === $due->id
        && $event->workspaceId === $this->workspace->id
        && $event->dueAt === '2026-12-29T09:55:00+00:00');
    Event::assertDispatched(LeadFollowUpDue::class, fn (LeadFollowUpDue $event): bool => $event->leadId === $elsewhere->id);
    expect(Lead::withoutWorkspaceScope()->findOrFail($due->id)->follow_up_reminded_at)->not->toBeNull();

    // A new time is reminded of again when it comes.
    enterWorkspace($this->workspace);
    $this->put(route('leads.follow-up.update', $due), ['pick' => 'custom', 'at' => '2026-12-29T14:00'])->assertRedirect();
    app(CurrentWorkspace::class)->forget();
    $this->travelTo(CarbonImmutable::parse('2026-12-29 11:05:00', 'UTC'));

    $this->artisan('crm:follow-ups-due')->assertSuccessful();

    Event::assertDispatchedTimes(LeadFollowUpDue::class, 4);
    Event::assertDispatched(LeadFollowUpDue::class, fn (LeadFollowUpDue $event): bool => $event->leadId === $due->id && $event->dueAt === '2026-12-29T11:00:00+00:00');
});

it('looks for due follow-ups every five minutes', function (): void {
    $events = collect(app(Schedule::class)->events())->filter(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'crm:follow-ups-due'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('*/5 * * * *')
        ->and($events->first()->withoutOverlapping)->toBeTrue();
});

it('keeps a lead\'s follow-up inside its workspace', function (): void {
    workspaceIsolation(fn (): Lead => followUpsLead('Isolated Iman', CarbonImmutable::now()->addDay()))
        ->update(fn (Lead $lead): string => route('leads.follow-up.update', $lead), ['pick' => 'tomorrow'])
        ->delete(fn (Lead $lead): string => route('leads.follow-up.destroy', $lead))
        ->assert();
});

it('keeps the follow-up lists inside their workspace', function (): void {
    workspaceIsolation(fn (): Lead => followUpsLead('Isolated Iman', CarbonImmutable::now()->subHour()))
        ->list(route('leads.index', ['due' => 'overdue']), fn (): string => 'Isolated Iman')
        ->assert();
});

it('writes the follow-up card in Arabic', function (): void {
    app()->setLocale('ar');
    $lead = followUpsLead('عمر', CarbonImmutable::now()->subHour());

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSeeText('المتابعة')
        ->assertSeeText('غدًا')
        ->assertSeeText('الأسبوع القادم')
        ->assertDontSee('crm.follow_up.');
});
