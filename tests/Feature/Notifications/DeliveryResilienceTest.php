<?php

declare(strict_types=1);

use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

/*
 * Resilience of the new-lead alerts (P1-22, S9-10), on the database queue the way production
 * runs them: a visitor's request never depends on Telegram or the mail server, a failed send
 * is tried again, and a wait Telegram asks for is not a failure.
 */

beforeEach(function (): void {
    config([
        'queue.default' => 'database',
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
        'services.turnstile.site_key' => null,
        'services.turnstile.secret' => null,
    ]);

    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->telegram = app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn (): NotificationChannel => NotificationChannel::factory()
        ->for($this->workspace->owner, 'user')
        ->telegram('777000111')
        ->create());
});

/**
 * The workspace's published Freelancer website at sara.{sites.domain}, and its contact section.
 *
 * @return array{0: Website, 1: PageSection}
 */
function deliveryResilienceWebsite(): array
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function (): array {
        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::Arabic->locales());
        $website->update(['slug' => 'sara']);
        app(PublishWebsite::class)->handle($website, test()->workspace->owner);

        return [$website, PageSection::query()->where('website_id', $website->id)->where('type', 'contact')->sole()];
    });
}

/**
 * A visitor sends the contact form the way the page's script does.
 */
function deliveryResilienceSubmit(): TestResponse
{
    [$website, $section] = deliveryResilienceWebsite();

    return test()->withHeader('Accept', 'application/json')->post(route('sites.forms.store', ['site' => 'sara']), [
        FormSchema::SECTION_INPUT => $section->id,
        FormSchema::LOCALE_INPUT => 'ar',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue($website->id, $section->id, now()->getTimestamp() - 10),
        FormSchema::HONEYPOT_INPUT => '',
        'name' => 'سارة أحمد',
        'email' => 'sara@example.com',
        'phone' => '01012345678',
        'message' => 'أرغب في الاستفسار.',
    ]);
}

/**
 * Works every job that is due, one at a time the way a separate worker process would, then waits the given seconds.
 */
function deliveryResilienceWorkQueue(int $thenWaitSeconds = 0): void
{
    /** @var DatabaseQueue $queue */
    $queue = Queue::connection('database');

    while ($queue->pendingSize() > 0) {
        app(CurrentWorkspace::class)->forget();
        Context::flush();

        test()->artisan('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0])->assertSuccessful();
    }

    test()->travel($thenWaitSeconds)->seconds();
}

/**
 * The delivery of the new lead to the given kind of channel.
 */
function deliveryResilienceDelivery(ChannelType $type): NotificationDelivery
{
    return NotificationDelivery::withoutWorkspaceScope()->whereHas('channel', fn ($query) => $query->where('type', $type))->sole();
}

/**
 * The Bot API answer telling Tawasol to wait the given seconds.
 *
 * @return array<string, mixed>
 */
function deliveryResilienceSlowDown(int $seconds): array
{
    return ['ok' => false, 'error_code' => 429, 'description' => "Too Many Requests: retry after {$seconds}", 'parameters' => ['retry_after' => $seconds]];
}

it('keeps the visitor\'s request when Telegram answers 500, and sends the alert on the retry, once', function (): void {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::sequence()
            ->push(['ok' => false, 'error_code' => 500, 'description' => 'Internal Server Error'], 500)
            ->push(['ok' => true, 'result' => ['message_id' => 42]]),
    ]);

    deliveryResilienceSubmit()->assertOk()->assertJsonPath('ok', true);

    $lead = Lead::withoutWorkspaceScope()->sole();
    expect(FormSubmission::withoutWorkspaceScope()->sole()->lead_id)->toBe($lead->id);

    deliveryResilienceWorkQueue(thenWaitSeconds: 61);

    expect(deliveryResilienceDelivery(ChannelType::Telegram))
        ->status->toBe(DeliveryStatus::Pending)
        ->attempts->toBe(1)
        ->last_error->toBe('TelegramRequestFailed: Telegram sendMessage failed (500): Internal Server Error')
        ->and(deliveryResilienceDelivery(ChannelType::Mail)->status)->toBe(DeliveryStatus::Sent);

    deliveryResilienceWorkQueue(thenWaitSeconds: 3600);
    deliveryResilienceWorkQueue();

    expect(deliveryResilienceDelivery(ChannelType::Telegram))
        ->status->toBe(DeliveryStatus::Sent)
        ->attempts->toBe(2)
        ->provider_message_id->toBe('42')
        ->last_error->toBeNull()
        ->and($this->telegram->refresh()->enabled)->toBeTrue()
        ->and(Lead::withoutWorkspaceScope()->sole()->id)->toBe($lead->id);
    Http::assertSentCount(2);
    Mail::assertSent(NewLeadMail::class, 1);
});

it('keeps the visitor\'s request when the mail server fails, and sends the email on the retry, once', function (): void {
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 42]])]);
    $mailer = Mail::getFacadeRoot();
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP down: connection refused'));

    deliveryResilienceSubmit()->assertOk()->assertJsonPath('ok', true);

    $lead = Lead::withoutWorkspaceScope()->sole();
    expect(FormSubmission::withoutWorkspaceScope()->sole()->lead_id)->toBe($lead->id);

    deliveryResilienceWorkQueue(thenWaitSeconds: 61);

    expect(deliveryResilienceDelivery(ChannelType::Mail))
        ->status->toBe(DeliveryStatus::Pending)
        ->attempts->toBe(1)
        ->last_error->toBe('RuntimeException: SMTP down: connection refused')
        ->and(deliveryResilienceDelivery(ChannelType::Telegram)->status)->toBe(DeliveryStatus::Sent);

    Mail::swap($mailer);
    Mail::fake();
    deliveryResilienceWorkQueue(thenWaitSeconds: 3600);
    deliveryResilienceWorkQueue();

    expect(deliveryResilienceDelivery(ChannelType::Mail))
        ->status->toBe(DeliveryStatus::Sent)
        ->attempts->toBe(2)
        ->last_error->toBeNull();
    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->lead->id === $lead->id && $mail->hasTo($this->workspace->owner->email));
    Mail::assertSentCount(1);
    Http::assertSentCount(1);
});

it('does not count the waits Telegram asks for as failed tries', function (): void {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::sequence()
            ->push(deliveryResilienceSlowDown(2), 429)
            ->push(deliveryResilienceSlowDown(2), 429)
            ->push(deliveryResilienceSlowDown(2), 429)
            ->push(deliveryResilienceSlowDown(2), 429)
            ->push(deliveryResilienceSlowDown(2), 429)
            ->push(['ok' => true, 'result' => ['message_id' => 42]]),
    ]);
    deliveryResilienceSubmit()->assertOk();

    for ($run = 0; $run < 6; $run++) {
        deliveryResilienceWorkQueue(thenWaitSeconds: 3);
    }

    expect(deliveryResilienceDelivery(ChannelType::Telegram))
        ->status->toBe(DeliveryStatus::Sent)
        ->attempts->toBe(6)
        ->provider_message_id->toBe('42');
    Http::assertSentCount(6);
});

it('still fails the alert after 4 failed sends when Telegram also asked to wait in between', function (): void {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::sequence()
            ->push(deliveryResilienceSlowDown(2), 429)
            ->push(['ok' => false, 'error_code' => 500, 'description' => 'Internal Server Error'], 500)
            ->push(deliveryResilienceSlowDown(2), 429)
            ->whenEmpty(Http::response(['ok' => false, 'error_code' => 502, 'description' => 'Bad Gateway'], 502)),
    ]);
    deliveryResilienceSubmit()->assertOk();

    for ($run = 0; $run < 8; $run++) {
        deliveryResilienceWorkQueue(thenWaitSeconds: 901);
    }

    expect(deliveryResilienceDelivery(ChannelType::Telegram))
        ->status->toBe(DeliveryStatus::Failed)
        ->attempts->toBe(6)
        ->last_error->toBe('TelegramRequestFailed: Telegram sendMessage failed (502): Bad Gateway');
    Http::assertSentCount(6);
});

it('gives up on a chat that keeps asking to wait, after 20 runs', function (): void {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*' => Http::response(deliveryResilienceSlowDown(1), 429)]);
    deliveryResilienceSubmit()->assertOk();

    for ($run = 0; $run < 22; $run++) {
        deliveryResilienceWorkQueue(thenWaitSeconds: 2);
    }

    expect(deliveryResilienceDelivery(ChannelType::Telegram))
        ->status->toBe(DeliveryStatus::Failed)
        ->attempts->toBe(20);
    Http::assertSentCount(20);
});
