<?php

declare(strict_types=1);

use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Actions\DeliverNotification;
use App\Modules\Notifications\Contracts\DeliveryHealth;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Jobs\SendDelivery;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Psr\Log\LoggerInterface;
use Tests\Support\IntakeSubmissions;

/**
 * A lead recorded through the intake on a new website of the current workspace.
 *
 * @param  array<string, mixed>  $overrides
 */
function leadAlertsRecordLead(array $overrides = []): Lead
{
    $result = IntakeSubmissions::record(Website::factory()->create(), $overrides);

    return Lead::query()->findOrFail($result->leadId);
}

/**
 * Works the next queued job the way a separate worker process would.
 */
function leadAlertsWorkNextJob(): void
{
    app(CurrentWorkspace::class)->forget();
    Context::flush();

    test()->artisan('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0])->assertSuccessful();
}

it('gives the owner a mail channel on the first alert and queues one delivery for it', function (): void {
    $workspace = enterWorkspace();
    Queue::fake();

    $lead = leadAlertsRecordLead();

    $channel = NotificationChannel::query()->sole();
    expect($channel)
        ->user_id->toBe($workspace->owner_id)
        ->type->toBe(ChannelType::Mail)
        ->address->toBeNull()
        ->enabled->toBeTrue()
        ->verified_at->not->toBeNull();
    expect(NotificationDelivery::query()->sole())
        ->channel_id->toBe($channel->id)
        ->event->toBe(NotificationEvent::LeadCreated)
        ->subject_id->toBe($lead->id)
        ->idempotency_key->toBe("lead.created:{$lead->id}:{$channel->id}")
        ->status->toBe(DeliveryStatus::Pending)
        ->attempts->toBe(0);
    Queue::assertPushed(SendDelivery::class, fn (SendDelivery $job): bool => $job->deliveryId === NotificationDelivery::query()->sole()->id);

    leadAlertsRecordLead();

    expect(NotificationChannel::query()->count())->toBe(1)
        ->and(NotificationDelivery::query()->count())->toBe(2);
});

it('retries a delivery four times, 1, 5 and 15 minutes apart', function (): void {
    $job = new SendDelivery('01J00000000000000000000000');

    expect($job->maxExceptions)->toBe(4)
        ->and($job->backoff())->toBe([60, 300, 900]);
});

it('emails the owner about a new lead', function (): void {
    $workspace = enterWorkspace();
    Mail::fake();

    $lead = leadAlertsRecordLead();

    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->hasTo($workspace->owner->email)
        && $mail->lead->id === $lead->id
        && count($mail->to) === 1);
    expect(NotificationDelivery::query()->sole())
        ->status->toBe(DeliveryStatus::Sent)
        ->sent_at->not->toBeNull()
        ->attempts->toBe(1)
        ->last_error->toBeNull();
});

it('follows the owner\'s account email when it changes', function (): void {
    $workspace = enterWorkspace();
    Mail::fake();
    leadAlertsRecordLead();
    $workspace->owner->forceFill(['email' => 'new-address@example.com'])->save();

    leadAlertsRecordLead();

    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->hasTo('new-address@example.com'));
});

it('writes in the owner\'s language, else the workspace\'s', function (?string $ownerLocale, string $workspaceLocale, string $expected): void {
    $workspace = enterWorkspace(Workspace::factory()->create(['default_locale' => $workspaceLocale]));
    $workspace->owner->forceFill(['locale' => $ownerLocale])->save();
    Mail::fake();

    leadAlertsRecordLead();

    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->locale === $expected);
})->with([
    'owner chose English' => ['en', 'ar', 'en'],
    'owner chose Arabic' => ['ar', 'en', 'ar'],
    'no choice, Arabic workspace' => [null, 'ar', 'ar'],
    'no choice, English workspace' => [null, 'en', 'en'],
]);

it('never sends the same alert twice for a repeated event', function (): void {
    enterWorkspace();
    Mail::fake();
    $lead = leadAlertsRecordLead();

    LeadCreated::dispatch($lead->id, $lead->workspace_id, $lead->website_id, 'contact');
    LeadCreated::dispatch($lead->id, $lead->workspace_id, $lead->website_id, 'contact');

    expect(NotificationDelivery::query()->count())->toBe(1);
    Mail::assertSentCount(1);
});

it('never sends a delivery again once it is sent', function (): void {
    enterWorkspace();
    Mail::fake();
    leadAlertsRecordLead();

    app(DeliverNotification::class)->handle(NotificationDelivery::query()->sole()->id, 2);

    Mail::assertSentCount(1);
    expect(NotificationDelivery::query()->sole()->attempts)->toBe(1);
});

it('sends nothing to a channel whose new-lead alert is off', function (): void {
    $workspace = enterWorkspace();
    Mail::fake();
    $channel = NotificationChannel::factory()->for($workspace->owner, 'user')->create();
    NotificationPreference::factory()->for($channel, 'channel')->create(['event' => NotificationEvent::LeadCreated, 'enabled' => false]);

    leadAlertsRecordLead();

    expect(NotificationDelivery::query()->exists())->toBeFalse();
    Mail::assertNothingSent();
});

it('sends to a channel whose preference row is on, and to none that is turned off', function (): void {
    $workspace = enterWorkspace();
    Queue::fake();
    $owners = NotificationChannel::factory()->for($workspace->owner, 'user')->create();
    NotificationPreference::factory()->for($owners, 'channel')->create(['enabled' => true]);
    NotificationChannel::factory()->disabled()->create();

    leadAlertsRecordLead();

    expect(NotificationDelivery::query()->pluck('channel_id')->all())->toBe([$owners->id]);
});

it('keeps an owner\'s turned-off mail channel off', function (): void {
    $workspace = enterWorkspace();
    Mail::fake();
    NotificationChannel::factory()->for($workspace->owner, 'user')->disabled()->create();

    leadAlertsRecordLead();

    expect(NotificationChannel::query()->count())->toBe(1)
        ->and(NotificationDelivery::query()->exists())->toBeFalse();
    Mail::assertNothingSent();
});

it('skips a delivery whose lead or channel went away before it was sent', function (string $change, string $reason): void {
    enterWorkspace();
    Queue::fake();
    $lead = leadAlertsRecordLead();
    $delivery = NotificationDelivery::query()->sole();
    Mail::fake();

    match ($change) {
        'lead deleted' => $lead->delete(),
        'channel turned off' => $delivery->channel->update(['enabled' => false]),
        'telegram' => $delivery->channel->update(['type' => ChannelType::Telegram, 'address' => '123456789']),
    };
    app(DeliverNotification::class)->handle($delivery->id, 1);

    expect($delivery->refresh())
        ->status->toBe(DeliveryStatus::Skipped)
        ->last_error->toBe($reason);
    Mail::assertNothingSent();
})->with([
    'lead deleted' => ['lead deleted', 'The lead no longer exists.'],
    'channel turned off' => ['channel turned off', 'The channel was turned off.'],
    'telegram without a configured bot' => ['telegram', 'Telegram is not available.'],
]);

it('records a failure after the last retry, logs it for staff and never touches the lead', function (): void {
    config(['queue.default' => 'database']);
    $workspace = enterWorkspace();
    $lead = leadAlertsRecordLead();
    $leadBefore = $lead->getAttributes();
    $ops = Mockery::spy(LoggerInterface::class);
    Log::spy();
    Log::shouldReceive('channel')->with('ops')->andReturn($ops);
    Mail::shouldReceive('to')->andThrow(new RuntimeException("SMTP down:\nconnection refused"));

    foreach (range(1, 4) as $attempt) {
        leadAlertsWorkNextJob();

        $delivery = NotificationDelivery::withoutWorkspaceScope()->sole();
        expect($delivery->attempts)->toBe($attempt)
            ->and($delivery->last_error)->toBe('RuntimeException: SMTP down: connection refused')
            ->and($delivery->status)->toBe($attempt < 4 ? DeliveryStatus::Pending : DeliveryStatus::Failed);

        $this->travel([60, 300, 900, 0][$attempt - 1] + 1)->seconds();
    }

    leadAlertsWorkNextJob();
    expect(NotificationDelivery::withoutWorkspaceScope()->sole()->attempts)->toBe(4);
    $ops->shouldHaveReceived('warning')->once()->with('Notification delivery failed.', Mockery::on(
        fn (array $context): bool => $context['delivery_id'] === $delivery->id
            && $context['workspace_id'] === $workspace->id
            && $context['event'] === 'lead.created'
            && $context['attempts'] === 4
            && $context['error'] === RuntimeException::class,
    ));
    expect(Lead::withoutWorkspaceScope()->findOrFail($lead->id)->getAttributes())->toEqual($leadBefore)
        ->and(app(DeliveryHealth::class)->failedSince(now()->subHour()))->toBe(1);
});

it('keeps the lead when the email cannot be sent right away', function (): void {
    enterWorkspace();
    Exceptions::fake();
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

    $result = IntakeSubmissions::record(Website::factory()->create());

    expect(Lead::query()->sole()->id)->toBe($result->leadId)
        ->and(NotificationDelivery::query()->sole())
        ->status->toBe(DeliveryStatus::Failed)
        ->last_error->toBe('RuntimeException: SMTP down');
    Exceptions::assertReported(RuntimeException::class);
});

it('alerts only the owner of the lead\'s workspace', function (): void {
    $other = Workspace::factory()->create();
    $othersChannel = app(CurrentWorkspace::class)->runAs($other->toContext(), fn (): NotificationChannel => NotificationChannel::factory()->for($other->owner, 'user')->create());
    $workspace = enterWorkspace();
    Mail::fake();
    $lead = leadAlertsRecordLead();

    app(CurrentWorkspace::class)->runAs($other->toContext(), function () use ($lead): void {
        LeadCreated::dispatch($lead->id, $lead->workspace_id, $lead->website_id, 'contact');
    });

    Mail::assertSentCount(1);
    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->hasTo($workspace->owner->email));
    Mail::assertNotSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->hasTo($other->owner->email));
    expect(NotificationDelivery::withoutWorkspaceScope()->pluck('workspace_id')->unique()->all())->toBe([$workspace->id])
        ->and(NotificationDelivery::withoutWorkspaceScope()->where('channel_id', $othersChannel->id)->exists())->toBeFalse();
});

it('ignores a lead of a workspace that no longer exists', function (): void {
    $workspace = Workspace::factory()->create();
    $workspace->delete();
    Mail::fake();

    LeadCreated::dispatch('01J00000000000000000000000', $workspace->id, null, 'contact');

    expect(NotificationDelivery::withoutWorkspaceScope()->exists())->toBeFalse();
    Mail::assertNothingSent();
});

it('counts the deliveries that failed for good across workspaces', function (): void {
    foreach ([Workspace::factory()->create(), Workspace::factory()->create()] as $workspace) {
        app(CurrentWorkspace::class)->runAs($workspace->toContext(), function (): void {
            NotificationDelivery::factory()->failed()->create();
            NotificationDelivery::factory()->create();
        });
    }
    $this->travel(2)->hours();
    app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): NotificationDelivery => NotificationDelivery::factory()->failed()->create());

    expect(app(DeliveryHealth::class)->failedSince(now()->subHour()))->toBe(1)
        ->and(app(DeliveryHealth::class)->failedSince(now()->subDay()))->toBe(3);
});
