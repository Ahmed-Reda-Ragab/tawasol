<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Notifications\Actions\RecordFailedDelivery;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Jobs\SendDelivery;
use App\Modules\Notifications\Mail\ChannelFailingMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Services\DeliveryError;
use App\Modules\Workspace\Models\WorkspaceMember;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    config([
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
    ]);
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00:00', 'UTC'));
    $this->workspace = enterWorkspace();
    $this->owner = $this->workspace->owner;
    $this->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->owner);
});

/**
 * The owner's connected Telegram chat.
 */
function deliveryLogTelegram(string $chatName = 'Ahmed Reda'): NotificationChannel
{
    return NotificationChannel::factory()->for(test()->owner, 'user')->telegram('777000111')
        ->create(['settings' => ['hide_contact_details' => false, 'chat_name' => $chatName]]);
}

/**
 * The owner's mail channel.
 */
function deliveryLogMail(): NotificationChannel
{
    return NotificationChannel::factory()->for(test()->owner, 'user')->create();
}

/**
 * A finished delivery of the channel, updated the given minutes ago.
 */
function deliveryLogFinished(NotificationChannel $channel, DeliveryStatus $status, int $minutesAgo, string $error = 'TelegramRequestFailed: Telegram sendMessage failed (500): Internal Server Error'): NotificationDelivery
{
    return NotificationDelivery::factory()->for($channel, 'channel')->create([
        'status' => $status,
        'attempts' => 4,
        'last_error' => $status === DeliveryStatus::Failed ? $error : null,
        'created_at' => now()->subMinutes($minutesAgo),
        'updated_at' => now()->subMinutes($minutesAgo),
    ]);
}

/**
 * The queue gives up on a pending delivery of the channel now.
 */
function deliveryLogFailNow(NotificationChannel $channel): NotificationDelivery
{
    $delivery = NotificationDelivery::factory()->for($channel, 'channel')->create(['attempts' => 4]);
    app(RecordFailedDelivery::class)->handle($delivery->id, new RuntimeException('Telegram sendMessage failed (500): Internal Server Error'));

    return $delivery->refresh();
}

it('lists every alert newest first with its status, attempts and error', function (): void {
    $telegram = deliveryLogTelegram();
    $mail = deliveryLogMail();
    deliveryLogFinished($mail, DeliveryStatus::Sent, 30);
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 10);

    $this->get(route('settings.notifications'))->assertSee('href="'.route('settings.notifications.deliveries').'"', false);

    $this->get(route('settings.notifications.deliveries'))
        ->assertOk()
        ->assertSeeInOrder(['Telegram · Ahmed Reda', 'Failed', 'TelegramRequestFailed: Telegram sendMessage failed (500)', 'Email', 'Sent'])
        ->assertSee('action="'.route('settings.notifications.deliveries.retry', NotificationDelivery::query()->where('status', 'failed')->sole()).'"', false);
});

it('filters the log by status, event and channel, ignoring values it does not know', function (array $query, int $rows): void {
    $telegram = deliveryLogTelegram();
    $mail = deliveryLogMail();
    deliveryLogFinished($mail, DeliveryStatus::Sent, 30);
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 20);
    NotificationDelivery::factory()->for($mail, 'channel')->create(['event' => NotificationEvent::FollowUpDue, 'status' => DeliveryStatus::Skipped]);

    $response = $this->get(route('settings.notifications.deliveries', $query))->assertOk();

    expect(substr_count((string) $response->getContent(), '<tr data-delivery='))->toBe($rows);
})->with([
    'everything' => [[], 3],
    'failed only' => [['status' => 'failed'], 1],
    'follow-up reminders' => [['event' => 'followup.due'], 1],
    'unknown status' => [['status' => 'lost'], 3],
    'unknown channel' => [['channel' => '01JUNKNOWNCHANNEL000000000'], 3],
]);

it('filters the log by channel', function (): void {
    $telegram = deliveryLogTelegram();
    $mail = deliveryLogMail();
    deliveryLogFinished($mail, DeliveryStatus::Sent, 30);
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 20);

    $response = $this->get(route('settings.notifications.deliveries', ['channel' => $telegram->id]))->assertOk();

    expect(substr_count((string) $response->getContent(), '<tr data-delivery='))->toBe(1);
});

it('keeps tokens and email addresses out of the errors it stores and shows', function (): void {
    $error = DeliveryError::describe(new RuntimeException('cURL error 28 for https://api.telegram.org/bot123456789:AAHdqTcvCH1vGWJxfSeofSAs0K5PALDsaw/sendMessage to sara@example.com'));

    expect($error)->toBe('RuntimeException: cURL error 28 for https://api.telegram.org/bot[token]/sendMessage to [email]')
        ->and(DeliveryError::sanitize('Token 987654321:ZYXwvuTSRqpoNMLkjiHGFedcba_-12345 Bearer abc.def'))->toBe('Token [token] Bearer [token]');

    deliveryLogFinished(deliveryLogMail(), DeliveryStatus::Failed, 5, 'RuntimeException: mailbox omar@example.com is full');

    $this->get(route('settings.notifications.deliveries'))
        ->assertOk()
        ->assertSee('mailbox [email] is full')
        ->assertDontSee('omar@example.com');
});

it('sends a failed alert again once, however often it is asked', function (): void {
    Queue::fake();
    $delivery = deliveryLogFinished(deliveryLogTelegram(), DeliveryStatus::Failed, 5);

    $this->post(route('settings.notifications.deliveries.retry', $delivery))
        ->assertRedirect(route('settings.notifications.deliveries'))
        ->assertSessionHas('status', __('notifications.deliveries.retried'));
    $this->post(route('settings.notifications.deliveries.retry', $delivery))
        ->assertSessionHas('status', __('notifications.deliveries.not_failed'));

    expect($delivery->refresh())->status->toBe(DeliveryStatus::Pending)->attempts->toBe(0)->last_error->toBeNull();
    Queue::assertPushed(SendDelivery::class, 1);
    Queue::assertPushed(SendDelivery::class, fn (SendDelivery $job): bool => $job->deliveryId === $delivery->id);
});

it('does not send again an alert that went out or was skipped', function (DeliveryStatus $status): void {
    Queue::fake();
    $delivery = deliveryLogFinished(deliveryLogMail(), $status, 5);

    $this->post(route('settings.notifications.deliveries.retry', $delivery))->assertSessionHas('status', __('notifications.deliveries.not_failed'));

    expect($delivery->refresh()->status)->toBe($status);
    Queue::assertNothingPushed();
})->with([DeliveryStatus::Sent, DeliveryStatus::Skipped]);

it('lets only the owner send an alert again', function (): void {
    Queue::fake();
    $delivery = deliveryLogFinished(deliveryLogTelegram(), DeliveryStatus::Failed, 5);
    $member = User::factory()->create(['locale' => 'en']);
    WorkspaceMember::factory()->for($this->workspace)->create(['user_id' => $member->id]);

    $this->actingAs($member)->get(route('settings.notifications.deliveries'))
        ->assertOk()
        ->assertDontSee(route('settings.notifications.deliveries.retry', $delivery));
    $this->actingAs($member)->post(route('settings.notifications.deliveries.retry', $delivery))->assertForbidden();

    expect($delivery->refresh()->status)->toBe(DeliveryStatus::Failed);
    Queue::assertNothingPushed();
});

it('keeps the delivery log inside its workspace', function (): void {
    workspaceIsolation(fn (): NotificationDelivery => NotificationDelivery::factory()->failed()->for(
        NotificationChannel::factory()->telegram('555000111')->state(['settings' => ['chat_name' => 'Isolated Chat']]),
        'channel',
    )->create())
        ->list(route('settings.notifications.deliveries'), fn (): string => 'Isolated Chat')
        ->update(fn (NotificationDelivery $delivery): string => route('settings.notifications.deliveries.retry', $delivery), [], 'POST')
        ->assert();
});

it('emails the owner once a day when a channel fails three alerts in a row', function (): void {
    Mail::fake();
    $telegram = deliveryLogTelegram();
    deliveryLogMail();
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 20);

    deliveryLogFailNow($telegram);
    Mail::assertNothingSent();

    $this->travel(1)->minutes();
    deliveryLogFailNow($telegram);
    $this->travel(1)->minutes();
    deliveryLogFailNow($telegram);

    Mail::assertSentCount(1);
    Mail::assertSent(ChannelFailingMail::class, fn (ChannelFailingMail $mail): bool => $mail->hasTo($this->owner->email)
        && $mail->failingChannel->is($telegram)
        && $mail->failures === 3);
    expect(NotificationDelivery::query()->where('event', NotificationEvent::ChannelFailing)->sole())
        ->channel_id->not->toBe($telegram->id)
        ->subject_id->toBe($telegram->id)
        ->status->toBe(DeliveryStatus::Sent);

    // The next day it keeps failing: one more email.
    $this->travelTo(CarbonImmutable::parse('2026-12-30 09:00:00', 'UTC'));
    deliveryLogFailNow($telegram);

    Mail::assertSentCount(2);
});

it('starts counting again after an alert gets through', function (): void {
    Mail::fake();
    $telegram = deliveryLogTelegram();
    deliveryLogMail();
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 30);
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 20);
    deliveryLogFinished($telegram, DeliveryStatus::Sent, 10);

    deliveryLogFailNow($telegram);

    Mail::assertNothingSent();
});

it('never sends the alert through the failing channel, nor when the owner turned it off', function (): void {
    Mail::fake();
    $mail = deliveryLogMail();
    deliveryLogFinished($mail, DeliveryStatus::Failed, 20);
    deliveryLogFinished($mail, DeliveryStatus::Failed, 10);
    deliveryLogFailNow($mail);

    $telegram = deliveryLogTelegram();
    NotificationPreference::query()->create(['channel_id' => $mail->id, 'event' => NotificationEvent::ChannelFailing, 'enabled' => false]);
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 20);
    deliveryLogFinished($telegram, DeliveryStatus::Failed, 10);
    deliveryLogFailNow($telegram);

    Mail::assertNothingSent();
    expect(NotificationDelivery::query()->where('event', NotificationEvent::ChannelFailing)->exists())->toBeFalse();
});

it('writes the failing-channel email in the owner\'s language, without secrets', function (): void {
    $telegram = deliveryLogTelegram('Ahmed Reda');
    $mail = (new ChannelFailingMail($telegram, 3, 'RuntimeException: https://api.telegram.org/bot123456789:AAHdqTcvCH1vGWJxfSeofSAs0K5PALDsaw/sendMessage', now()->subHour(), 'Africa/Cairo'))->locale('ar');

    expect($mail->envelope()->subject)->toBe('لا تصل تنبيهاتك عبر تيليجرام')
        ->and($mail->render())
        ->toContain('تعذّر إرسال آخر 3 تنبيهات عبر تيليجرام')
        ->toContain('Ahmed Reda')
        ->toContain('/bot[token]/')
        ->not->toContain('AAHdqTcvCH1vGWJxfSeofSAs0K5PALDsaw')
        ->toContain(e(route('settings.notifications.deliveries', ['channel' => $telegram->id, 'status' => 'failed'])));
});

it('shows the failing-channel alert as email only on the settings page', function (): void {
    deliveryLogTelegram();

    $this->get(route('settings.notifications'))
        ->assertOk()
        ->assertSeeText('A channel keeps failing')
        ->assertSee('name="events_shown[]" value="channel.failing"', false)
        ->assertSeeText('A channel keeps failing cannot be sent by Telegram.');
});

it('writes the delivery log in Arabic', function (): void {
    $this->owner->forceFill(['locale' => 'ar'])->save();
    app()->setLocale('ar');
    deliveryLogFinished(deliveryLogTelegram(), DeliveryStatus::Failed, 5);

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('settings.notifications.deliveries'))
        ->assertOk()
        ->assertSeeText('سجل الإرسال')
        ->assertSeeText('تعذّر الإرسال')
        ->assertSeeText('إعادة الإرسال')
        ->assertDontSee('notifications.deliveries.');
});
