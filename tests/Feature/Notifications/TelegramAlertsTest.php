<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Actions\DeliverNotification;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Exceptions\TelegramRequestFailed;
use App\Modules\Notifications\Jobs\SendDelivery;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Telegram\NewLeadMessage;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Support\IntakeSubmissions;

beforeEach(function (): void {
    config([
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
    ]);
});

/**
 * The current workspace, its owner reading in the given language, and the owner's connected Telegram chat.
 *
 * @param  array<string, mixed>  $settings
 * @return array{0: Workspace, 1: NotificationChannel}
 */
function telegramAlertsChannel(string $ownerLocale = 'en', array $settings = []): array
{
    $workspace = enterWorkspace();
    $workspace->owner->forceFill(['locale' => $ownerLocale])->save();
    $channel = NotificationChannel::factory()->for($workspace->owner, 'user')->telegram('777000111')
        ->create(['settings' => ['hide_contact_details' => false, 'chat_name' => 'Ahmed', ...$settings]]);

    return [$workspace, $channel];
}

/**
 * A lead recorded through the intake on a new website named "Sara Studio".
 *
 * @param  array<string, mixed>  $overrides
 */
function telegramAlertsRecordLead(array $overrides = []): Lead
{
    $result = IntakeSubmissions::record(Website::factory()->create(['name' => 'Sara Studio']), $overrides);

    return Lead::query()->findOrFail($result->leadId);
}

/**
 * Telegram accepts every message.
 */
function telegramAlertsTelegramAccepts(): void
{
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 42]]),
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function telegramAlertsSummary(array $overrides = []): LeadSummary
{
    return new LeadSummary(...[
        'id' => '01JLEAD0000000000000000000',
        'formType' => 'service_request',
        'status' => 'new',
        'contactName' => 'سارة أحمد',
        'email' => 'sara@example.com',
        'phone' => '010 1234 5678',
        'phoneE164' => '+201012345678',
        'message' => 'أحتاج شعارًا جديدًا.',
        'answers' => [],
        'websiteId' => '01JSITE0000000000000000000',
        'createdAt' => CarbonImmutable::parse('2026-12-28 08:42:00', 'UTC'),
        'locale' => 'ar',
        ...$overrides,
    ]);
}

it('sends the owner a short Telegram message about a new lead, with a link to it', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 08:42:00', 'UTC'));
    telegramAlertsChannel('en');
    Mail::fake();
    telegramAlertsTelegramAccepts();

    $lead = telegramAlertsRecordLead();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage'
        && $request['chat_id'] === '777000111'
        && $request['parse_mode'] === 'HTML'
        && $request['link_preview_options'] === ['is_disabled' => true]
        && $request['text'] === implode("\n", [
            '<b>New lead: Contact</b>',
            'Website: Sara Studio',
            'Name: سارة أحمد',
            'Phone: 01012345678',
            'Email: sara@example.com',
            'Message: أرغب في حجز استشارة.',
            'Received: December 28, 2026 10:42 AM',
            '',
            '<a href="'.route('leads.show', $lead).'">Open the lead</a>',
        ]));
    expect(NotificationDelivery::query()->whereHas('channel', fn ($query) => $query->where('type', ChannelType::Telegram))->sole())
        ->status->toBe(DeliveryStatus::Sent)
        ->provider_message_id->toBe('42')
        ->attempts->toBe(1)
        ->idempotency_key->toBe("lead.created:{$lead->id}:".NotificationChannel::query()->where('type', ChannelType::Telegram)->sole()->id);
    Mail::assertSent(NewLeadMail::class);
});

it('writes the Telegram message in Arabic for an Arabic-speaking owner', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 08:42:00', 'UTC'));
    telegramAlertsChannel('ar');
    Mail::fake();
    telegramAlertsTelegramAccepts();

    telegramAlertsRecordLead();

    Http::assertSent(fn (Request $request): bool => str_starts_with($request['text'], "<b>عميل محتمل جديد: تواصل</b>\nالموقع: Sara Studio\nالاسم: سارة أحمد\nالهاتف: 01012345678")
        && str_contains($request['text'], '>فتح العميل المحتمل</a>'));
});

it('escapes visitor text so it cannot add formatting, links or lines', function (): void {
    $html = (new NewLeadMessage(
        lead: telegramAlertsSummary([
            'contactName' => "Sara <b>VIP</b> & \"Co\"\nPhone: +20 000",
            'message' => '<a href="https://evil.test">Click</a> </code>',
            'formType' => null,
        ]),
        websiteName: 'Studio <i>One</i>',
        locale: Locale::English,
        timezone: 'Africa/Cairo',
        hideContactDetails: false,
    ))->html();

    expect($html)
        ->toContain('Name: Sara &lt;b&gt;VIP&lt;/b&gt; &amp; &quot;Co&quot; Phone: +20 000')
        ->toContain('Message: &lt;a href=&quot;https://evil.test&quot;&gt;Click&lt;/a&gt; &lt;/code&gt;')
        ->toContain('Website: Studio &lt;i&gt;One&lt;/i&gt;')
        ->toStartWith('<b>New lead</b>')
        ->not->toContain('<a href="https://evil.test">')
        ->not->toContain('<b>VIP</b>')
        ->not->toContain("\nPhone: +20 000");
});

it('cuts a long message to a short preview', function (): void {
    $html = (new NewLeadMessage(telegramAlertsSummary(['message' => str_repeat('a', 300)]), null, Locale::English, 'Africa/Cairo', false))->html();

    expect($html)->toContain('Message: '.str_repeat('a', 200).'...')
        ->not->toContain(str_repeat('a', 201));
});

it('leaves the phone and email out when the channel hides contact details', function (): void {
    telegramAlertsChannel('en', ['hide_contact_details' => true]);
    Mail::fake();
    telegramAlertsTelegramAccepts();

    telegramAlertsRecordLead();

    Http::assertSent(fn (Request $request): bool => str_contains($request['text'], "Name: سارة أحمد\nContact details are hidden in Telegram. Open the lead to see them.")
        && ! str_contains($request['text'], '01012345678')
        && ! str_contains($request['text'], 'sara@example.com'));
});

it('stops the chat and fails the alert at once when Telegram refuses it', function (int $status, string $description): void {
    [, $channel] = telegramAlertsChannel();
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => false, 'error_code' => $status, 'description' => $description], $status),
    ]);

    $lead = telegramAlertsRecordLead();

    Http::assertSentCount(1);
    expect(NotificationDelivery::query()->where('channel_id', $channel->id)->sole())
        ->status->toBe(DeliveryStatus::Failed)
        ->attempts->toBe(1)
        ->last_error->toBe("TelegramChatUnavailable: Telegram sendMessage failed ({$status}): {$description}")
        ->and($channel->refresh())
        ->enabled->toBeFalse()
        ->disabled_reason->toBe(DisabledReason::Blocked)
        ->and(Lead::query()->find($lead->id))->not->toBeNull();
    Mail::assertSent(NewLeadMail::class);
})->with([
    'the bot was blocked' => [403, 'Forbidden: bot was blocked by the user'],
    'the chat is gone' => [400, 'Bad Request: chat not found'],
]);

it('waits as long as Telegram asks when it limits the rate', function (): void {
    [, $channel] = telegramAlertsChannel();
    Queue::fake([SendDelivery::class]);
    telegramAlertsRecordLead();
    $delivery = NotificationDelivery::query()->where('channel_id', $channel->id)->sole();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response([
            'ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests: retry after 7', 'parameters' => ['retry_after' => 7],
        ], 429),
    ]);

    $job = (new SendDelivery($delivery->id))->withFakeQueueInteractions();
    $job->handle(app(DeliverNotification::class));

    $job->assertReleased(delay: 7);
    expect($delivery->refresh())
        ->status->toBe(DeliveryStatus::Pending)
        ->last_error->toBe('TelegramRateLimited: Telegram sendMessage failed (429): Too Many Requests: retry after 7')
        ->and($channel->refresh()->enabled)->toBeTrue();
});

it('never sends the same Telegram alert twice', function (): void {
    telegramAlertsChannel();
    Mail::fake();
    telegramAlertsTelegramAccepts();
    $lead = telegramAlertsRecordLead();
    $delivery = NotificationDelivery::query()->whereHas('channel', fn ($query) => $query->where('type', ChannelType::Telegram))->sole();

    LeadCreated::dispatch($lead->id, $lead->workspace_id, $lead->website_id, 'contact');
    app(DeliverNotification::class)->handle($delivery->id, 2);

    Http::assertSentCount(1);
    expect(NotificationDelivery::query()->count())->toBe(2)
        ->and($delivery->refresh()->attempts)->toBe(1);
});

it('retries when Telegram cannot be reached, without keeping the bot token', function (): void {
    [, $channel] = telegramAlertsChannel();
    Queue::fake([SendDelivery::class]);
    telegramAlertsRecordLead();
    $delivery = NotificationDelivery::query()->where('channel_id', $channel->id)->sole();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*' => Http::failedConnection('cURL error 28: timed out for https://api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage'),
    ]);

    expect(fn () => app(DeliverNotification::class)->handle($delivery->id, 1))
        ->toThrow(TelegramRequestFailed::class, 'Telegram sendMessage failed: the Bot API could not be reached.');

    expect($delivery->refresh())
        ->status->toBe(DeliveryStatus::Pending)
        ->last_error->toBe('TelegramRequestFailed: Telegram sendMessage failed: the Bot API could not be reached.')
        ->and($channel->refresh()->enabled)->toBeTrue();
});

it('sends no Telegram alert when its new-lead switch is off, and still emails', function (): void {
    [$workspace, $channel] = telegramAlertsChannel();
    NotificationPreference::factory()->for($channel, 'channel')->create(['event' => NotificationEvent::LeadCreated, 'enabled' => false]);
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake();

    telegramAlertsRecordLead();

    Http::assertNothingSent();
    Mail::assertSent(NewLeadMail::class, fn (NewLeadMail $mail): bool => $mail->hasTo($workspace->owner->email));
    expect(NotificationDelivery::query()->where('channel_id', $channel->id)->exists())->toBeFalse();
});

it('sends no email when the email switch is off, and still sends Telegram', function (): void {
    [$workspace] = telegramAlertsChannel();
    $mail = NotificationChannel::factory()->for($workspace->owner, 'user')->create();
    NotificationPreference::factory()->for($mail, 'channel')->create(['event' => NotificationEvent::LeadCreated, 'enabled' => false]);
    Mail::fake();
    telegramAlertsTelegramAccepts();

    telegramAlertsRecordLead();

    Mail::assertNothingSent();
    Http::assertSentCount(1);
});

it('skips a queued Telegram alert whose switch was turned off before it was sent', function (): void {
    [, $channel] = telegramAlertsChannel();
    Queue::fake([SendDelivery::class]);
    telegramAlertsRecordLead();
    $delivery = NotificationDelivery::query()->where('channel_id', $channel->id)->sole();
    NotificationPreference::factory()->for($channel, 'channel')->create(['enabled' => false]);
    Http::preventStrayRequests();
    Http::fake();

    app(DeliverNotification::class)->handle($delivery->id, 1);

    Http::assertNothingSent();
    expect($delivery->refresh())
        ->status->toBe(DeliveryStatus::Skipped)
        ->last_error->toBe('The event was turned off for the channel.');
});

it('queues no Telegram alert while no bot is configured, or for a stopped or disconnected chat', function (string $case): void {
    [, $channel] = telegramAlertsChannel();
    match ($case) {
        'no bot' => config(['services.telegram.bot_token' => null]),
        'stopped' => $channel->update(['enabled' => false, 'disabled_reason' => DisabledReason::Stopped]),
        'no chat' => $channel->update(['address' => null]),
    };
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake();

    telegramAlertsRecordLead();

    Http::assertNothingSent();
    expect(NotificationDelivery::query()->where('channel_id', $channel->id)->exists())->toBeFalse();
    Mail::assertSent(NewLeadMail::class);
})->with(['no bot', 'stopped', 'no chat']);
