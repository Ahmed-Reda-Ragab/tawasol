<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\SpamBlockType;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\SpamBlock;
use App\Modules\Crm\Services\FormIntake;
use App\Modules\Notifications\Jobs\SendDelivery;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\IntakeSubmissions;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['name' => 'Sara Owner'])->save();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
    $this->website = Website::factory()->create(['name' => 'Sara Studio']);
});

/**
 * A submission held in the spam folder because its sender was too fast.
 */
function spamFolderHeld(array $attributes = []): FormSubmission
{
    return FormSubmission::factory()->held(SpamReason::TooFast)->create(['website_id' => test()->website->id, ...$attributes]);
}

it('holds a submission from a blocked email or IP address without a lead or an alert', function (array $block, SpamReason $reason): void {
    Queue::fake();
    SpamBlock::factory()->create($block);

    $result = IntakeSubmissions::record($this->website, ['email' => '  Sara@Example.com ', 'ipHash' => hash('sha256', '203.0.113.7')]);

    expect($result->isSpam)->toBeTrue()
        ->and(FormSubmission::query()->sole())
        ->spam_verdict->toBe(SpamVerdict::Spam)
        ->spam_reason->toBe($reason)
        ->lead_id->toBeNull()
        ->and(Lead::query()->exists())->toBeFalse()
        ->and(Contact::query()->exists())->toBeFalse();
    Queue::assertNotPushed(SendDelivery::class);
})->with([
    'email' => [fn (): array => ['type' => SpamBlockType::Email, 'value' => 'sara@example.com'], SpamReason::BlockedEmail],
    'IP address' => [fn (): array => ['type' => SpamBlockType::Ip, 'value' => hash('sha256', '203.0.113.7')], SpamReason::BlockedIp],
]);

it('holds a submission whose text is full of links, and lets a link or two through', function (): void {
    IntakeSubmissions::record($this->website, ['message' => 'See https://a.example and www.b.example']);
    IntakeSubmissions::record($this->website, ['message' => 'Cheap https://a.example https://b.example http://c.example']);

    expect(FormSubmission::query()->orderBy('created_at')->orderBy('id')->pluck('spam_reason')->all())->toBe([null, SpamReason::Links])
        ->and(Lead::query()->count())->toBe(1);
});

it('does not block another workspace\'s senders', function (): void {
    app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): SpamBlock => SpamBlock::factory()->create(['value' => 'sara@example.com']));

    IntakeSubmissions::record($this->website);

    expect(Lead::query()->count())->toBe(1);
});

it('lists the held submissions, newest first, without the honeypot\'s bots', function (): void {
    IntakeSubmissions::record($this->website, ['spamVerdict' => 'spam', 'spamReason' => 'honeypot', 'name' => 'Bot', 'answers' => [['key' => 'name', 'label' => 'Name', 'value' => 'Honeypot Bot', 'type' => 'text']]]);
    $older = spamFolderHeld(['created_at' => now()->subDay(), 'answers' => [['key' => 'name', 'label' => 'Name', 'value' => 'Omar Older', 'type' => 'text']]]);
    $newer = FormSubmission::factory()->held(SpamReason::Links)->create([
        'website_id' => $this->website->id,
        'answers' => [
            ['key' => 'name', 'label' => 'Name', 'value' => 'Mona Newer', 'type' => 'text'],
            ['key' => 'email', 'label' => 'Email', 'value' => 'mona@example.com', 'type' => 'email'],
            ['key' => 'message', 'label' => 'Message', 'value' => 'Visit my shop', 'type' => 'textarea'],
        ],
    ]);
    Lead::factory()->create();

    $this->get(route('spam.index'))
        ->assertOk()
        ->assertSeeInOrder(['Mona Newer', 'Too many links', 'mona@example.com', 'Sara Studio', 'Visit my shop', 'Omar Older', 'Sent too fast'])
        ->assertDontSee('Honeypot Bot')
        ->assertSee('data-spam-item="'.$newer->id.'"', false)
        ->assertSee('data-spam-item="'.$older->id.'"', false)
        ->assertSee('<span aria-hidden="true">2</span>', false);
});

it('shows how many submissions wait in the spam folder on the leads pages', function (): void {
    spamFolderHeld();
    spamFolderHeld();

    $this->get(route('leads.index'))->assertOk()->assertSee('data-crm-nav-badge="spam.index"', false)->assertSeeText('2 waiting');

    FormSubmission::query()->delete();

    $this->get(route('leads.index'))->assertOk()->assertDontSee('data-crm-nav-badge', false);
});

it('makes exactly one lead from a submission that is not spam, and sends its alerts', function (): void {
    Queue::fake();
    $submission = spamFolderHeld(['answers' => [
        ['key' => 'name', 'label' => 'Name', 'value' => 'Omar Client', 'type' => 'text'],
        ['key' => 'email', 'label' => 'Email', 'value' => 'omar@example.com', 'type' => 'email'],
        ['key' => 'message', 'label' => 'Message', 'value' => 'I need a website.', 'type' => 'textarea'],
    ]]);

    $response = $this->patch(route('spam.update', $submission));

    $lead = Lead::query()->sole();
    $response->assertRedirect(route('leads.show', $lead))->assertSessionHas('status', __('crm.spam.released'));
    expect($lead)
        ->submission_id->toBe($submission->id)
        ->website_id->toBe($this->website->id)
        ->message->toBe('I need a website.')
        ->and($lead->contact)->name->toBe('Omar Client')->email_normalized->toBe('omar@example.com')
        ->and($submission->refresh())
        ->spam_verdict->toBe(SpamVerdict::Clean)
        ->spam_reason->toBe(SpamReason::TooFast)
        ->lead_id->toBe($lead->id)
        ->processed_at->not->toBeNull();
    expect(CrmActivity::query()->sole())->type->toBe(ActivityType::Created)->actor_id->toBe($this->workspace->owner->id);
    expect(NotificationDelivery::query()->count())->toBe(1);
    Queue::assertPushed(SendDelivery::class, 1);

    $this->get(route('leads.show', $lead))->assertOk()->assertSeeText('Sara Owner moved it out of spam');

    $this->patch(route('spam.update', $submission))->assertNotFound();

    expect(Lead::query()->count())->toBe(1)
        ->and(NotificationDelivery::query()->count())->toBe(1);
});

it('makes one lead when "Not spam" is pressed twice at once', function (): void {
    Event::fake([LeadCreated::class]);
    $submission = spamFolderHeld();

    $first = app(FormIntake::class)->release($submission, $this->workspace->owner);
    $second = app(FormIntake::class)->release(FormSubmission::query()->findOrFail($submission->id)->forceFill(['spam_verdict' => SpamVerdict::Spam]), $this->workspace->owner);

    expect($first)->not->toBeNull()
        ->and($second)->toBeNull()
        ->and(Lead::query()->count())->toBe(1);
    Event::assertDispatchedTimes(LeadCreated::class, 1);
});

it('adds a released submission to the contact who already wrote', function (): void {
    $contact = Contact::factory()->reachableAt('omar@example.com', null)->create(['name' => 'Omar']);
    $submission = spamFolderHeld(['answers' => [['key' => 'email', 'label' => 'Email', 'value' => 'OMAR@example.com', 'type' => 'email']]]);

    $this->patch(route('spam.update', $submission));

    expect(Contact::query()->count())->toBe(1)
        ->and(Lead::query()->sole()->contact_id)->toBe($contact->id);
});

it('deletes a held submission for good', function (): void {
    $submission = spamFolderHeld();

    $this->delete(route('spam.destroy', $submission))->assertRedirect(route('spam.index'))->assertSessionHas('status', __('crm.spam.deleted'));

    expect(FormSubmission::query()->exists())->toBeFalse();
});

it('only acts on submissions in the spam folder', function (Closure $makeSubmission): void {
    $submission = $makeSubmission();

    $this->patch(route('spam.update', $submission))->assertNotFound();
    $this->delete(route('spam.destroy', $submission))->assertNotFound();

    expect(FormSubmission::query()->count())->toBe(1);
})->with([
    'a clean one' => [fn (): FormSubmission => FormSubmission::factory()->create()],
    'a honeypot hit' => [fn (): FormSubmission => FormSubmission::factory()->held(SpamReason::Honeypot)->create()],
    'spam without a reason' => [fn (): FormSubmission => FormSubmission::factory()->spam()->create()],
]);

it('blocks the email or the IP address of a held submission once', function (string $type, Closure $expected): void {
    $submission = spamFolderHeld(['answers' => [['key' => 'email', 'label' => 'Email', 'value' => 'Spam@Example.com ', 'type' => 'email']]]);

    $this->post(route('spam-blocks.store'), ['type' => $type, 'submission' => $submission->id])
        ->assertRedirect(route('spam.index'))
        ->assertSessionHas('status');
    $this->post(route('spam-blocks.store'), ['type' => $type, 'submission' => $submission->id]);

    expect(SpamBlock::query()->sole())
        ->type->toBe(SpamBlockType::from($type))
        ->value->toBe($expected($submission))
        ->created_by->toBe($this->workspace->owner->id);
})->with([
    'email' => ['email', fn (): string => 'spam@example.com'],
    'IP address' => ['ip', fn (FormSubmission $submission): string => (string) $submission->ip_hash],
]);

it('blocks an email typed in, then unblocks it', function (): void {
    $this->post(route('spam-blocks.store'), ['type' => 'email', 'email' => 'Pest@Example.com'])->assertRedirect(route('spam.index'));

    $block = SpamBlock::query()->sole();
    expect($block->value)->toBe('pest@example.com');
    $this->get(route('spam.index'))->assertOk()->assertSee('pest@example.com');

    $this->delete(route('spam-blocks.destroy', $block))->assertRedirect(route('spam.index'))->assertSessionHas('status', __('crm.spam.unblocked', ['value' => 'pest@example.com']));

    expect(SpamBlock::query()->exists())->toBeFalse();
    IntakeSubmissions::record($this->website, ['email' => 'pest@example.com']);
    expect(Lead::query()->count())->toBe(1);
});

it('refuses a block with nothing to block', function (array $data, string $field): void {
    $this->from(route('spam.index'))->post(route('spam-blocks.store'), $data)->assertInvalid([$field]);

    expect(SpamBlock::query()->exists())->toBeFalse();
})->with([
    'an unknown type' => [['type' => 'phone', 'email' => 'a@example.com'], 'type'],
    'no email' => [['type' => 'email'], 'email'],
    'a malformed email' => [['type' => 'email', 'email' => 'not an email'], 'email'],
    'an IP address without a submission' => [['type' => 'ip'], 'submission'],
    'a submission without an email' => [fn (): array => ['type' => 'email', 'submission' => FormSubmission::factory()->spam()->create()->id], 'submission'],
    'another workspace\'s submission' => [fn (): array => ['type' => 'ip', 'submission' => app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): string => FormSubmission::factory()->spam()->create()->id)], 'submission'],
]);

it('purges spam older than 30 days in every workspace, and keeps the rest', function (): void {
    $old = spamFolderHeld(['created_at' => now()->subDays(31)]);
    $honeypot = FormSubmission::factory()->held(SpamReason::Honeypot)->create(['created_at' => now()->subDays(40)]);
    $recent = spamFolderHeld(['created_at' => now()->subDays(29)]);
    $released = FormSubmission::factory()->spam()->create(['created_at' => now()->subDays(60), 'lead_id' => Lead::factory()->create()->id]);
    $clean = FormSubmission::factory()->create(['created_at' => now()->subDays(60)]);
    $elsewhere = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): FormSubmission => FormSubmission::factory()->held()->create(['created_at' => now()->subDays(31)]));
    app(CurrentWorkspace::class)->forget();

    $this->artisan('crm:purge-spam')->assertSuccessful()->expectsOutputToContain('Deleted 3 spam submission(s)');

    expect(FormSubmission::withoutWorkspaceScope()->pluck('id')->all())->toEqualCanonicalizing([$recent->id, $released->id, $clean->id])
        ->and(FormSubmission::withoutWorkspaceScope()->whereKey([$old->id, $honeypot->id, $elsewhere->id])->exists())->toBeFalse();
});

it('purges spam every day', function (): void {
    $events = collect(app(Schedule::class)->events())->filter(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'crm:purge-spam'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('15 3 * * *');
});

it('keeps the spam folder inside its workspace', function (): void {
    workspaceIsolation(fn (): FormSubmission => FormSubmission::factory()->held()->create(['answers' => [['key' => 'name', 'label' => 'Name', 'value' => 'Isolated Visitor', 'type' => 'text']]]))
        ->list(route('spam.index'), fn (): string => 'Isolated Visitor')
        ->update(fn (FormSubmission $submission): string => route('spam.update', $submission), [], 'PATCH')
        ->delete(fn (FormSubmission $submission): string => route('spam.destroy', $submission))
        ->assert();
});

it('keeps the block list inside its workspace', function (): void {
    workspaceIsolation(fn (): SpamBlock => SpamBlock::factory()->create(['value' => 'isolated@example.com']))
        ->list(route('spam.index'), fn (): string => 'isolated@example.com')
        ->delete(fn (SpamBlock $block): string => route('spam-blocks.destroy', $block))
        ->assert();
});

it('writes the spam folder in Arabic, right to left', function (): void {
    app()->setLocale('ar');
    spamFolderHeld();

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('spam.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSeeText('ليست مزعجة')
        ->assertSeeText('أُرسل بسرعة مفرطة');
});
