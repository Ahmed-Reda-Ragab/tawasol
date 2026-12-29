<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationConnectionToken;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Workspace\Models\WorkspaceMember;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
    ]);
    $this->workspace = enterWorkspace();
    $this->owner = $this->workspace->owner;
    $this->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->owner);
});

/**
 * The owner's connected Telegram chat.
 *
 * @param  array<string, mixed>  $attributes
 */
function notificationSettingsTelegram(array $attributes = []): NotificationChannel
{
    return NotificationChannel::factory()->for(test()->owner, 'user')->telegram('777000111')
        ->create(['settings' => ['hide_contact_details' => false, 'chat_name' => 'Ahmed Reda (@ahmedreda)'], ...$attributes]);
}

/**
 * The pattern of a channel's ticked new-lead switch on the settings page.
 */
function notificationSettingsSwitch(NotificationChannel $channel): string
{
    return '~<input\s+type="checkbox"\s+name="events\['.$channel->id.'\]\[\]"\s+value="lead\.created"[^>]*\schecked~';
}

/**
 * A member of the current workspace who is not its owner.
 */
function notificationSettingsMember(): User
{
    $member = User::factory()->create(['locale' => 'en']);
    WorkspaceMember::factory()->for(test()->workspace)->create(['user_id' => $member->id]);

    return $member;
}

it('sends guests to the sign-in page', function (): void {
    auth()->logout();

    $this->get(route('settings.notifications'))->assertRedirect(route('login'));
    $this->post(route('settings.notifications.telegram.store'))->assertRedirect(route('login'));
});

it('lists every event with a switch per channel, and offers to connect Telegram', function (): void {
    $response = $this->get(route('settings.notifications'))
        ->assertOk()
        ->assertSeeText('Notifications')
        ->assertSeeText('Not connected')
        ->assertSeeText('Connect Telegram')
        ->assertSeeText('New lead')
        ->assertSeeText('A visitor sends a form on one of your websites.')
        ->assertSeeText('Email')
        ->assertSeeText($this->owner->email)
        ->assertSeeText('Save alerts');

    $mail = NotificationChannel::query()->sole();
    expect($mail)
        ->type->toBe(ChannelType::Mail)
        ->user_id->toBe($this->owner->id)
        ->and($response->getContent())->toMatch(notificationSettingsSwitch($mail));
});

it('shows the connected chat with its options, the test message and Disconnect', function (): void {
    $this->freezeSecond();
    $channel = notificationSettingsTelegram(['verified_at' => now()]);

    $response = $this->get(route('settings.notifications'))
        ->assertOk()
        ->assertSeeText('Connected')
        ->assertSeeText('Ahmed Reda (@ahmedreda)')
        ->assertSeeText('Hide contact details')
        ->assertSeeText('Send test message')
        ->assertSeeText('Disconnect')
        ->assertDontSeeText('Connect Telegram');

    expect($response->getContent())->toMatch(notificationSettingsSwitch($channel));
});

it('shows why Telegram alerts stopped and offers to connect again', function (DisabledReason $reason, string $explanation): void {
    notificationSettingsTelegram()->update(['enabled' => false, 'disabled_reason' => $reason, 'disabled_at' => now()]);

    $this->get(route('settings.notifications'))
        ->assertOk()
        ->assertSeeText('Stopped')
        ->assertSeeText($explanation)
        ->assertSeeText('Connect again')
        ->assertDontSeeText('Send test message');
})->with([
    'stopped' => [DisabledReason::Stopped, 'You sent /stop to the bot, so alerts are stopped.'],
    'blocked' => [DisabledReason::Blocked, 'The bot was blocked or the chat was deleted, so Telegram refused the alerts.'],
]);

it('says Telegram is not available while no bot is configured', function (): void {
    config(['services.telegram.bot_token' => null]);

    $this->get(route('settings.notifications'))
        ->assertOk()
        ->assertSeeText('Telegram alerts are not available yet.')
        ->assertDontSeeText('Connect Telegram');
    $this->post(route('settings.notifications.telegram.store'))->assertNotFound();

    expect(NotificationConnectionToken::query()->exists())->toBeFalse();
});

it('shows the one-time link after Connect, and its status until the chat is connected', function (): void {
    $this->post(route('settings.notifications.telegram.store'))
        ->assertRedirect(route('settings.notifications'))
        ->assertSessionHas('telegram_link', fn (string $link): bool => preg_match('~^https://t\.me/TawasolTestBot\?start=[A-Za-z0-9_-]{43}$~', $link) === 1);
    expect(NotificationConnectionToken::query()->sole()->user_id)->toBe($this->owner->id);

    $this->get(route('settings.notifications'))
        ->assertOk()
        ->assertSeeText('Open Telegram and press Start')
        ->assertSee('https://t.me/TawasolTestBot?start=', false)
        ->assertSeeText('The link works once and expires in 15 minutes.');

    $this->getJson(route('settings.notifications.telegram.show'))
        ->assertOk()
        ->assertExactJson(['connected' => false, 'connected_at' => null, 'chat' => null]);

    $this->freezeSecond();
    notificationSettingsTelegram(['verified_at' => now()]);

    $this->getJson(route('settings.notifications.telegram.show'))
        ->assertExactJson(['connected' => true, 'connected_at' => now()->toIso8601String(), 'chat' => 'Ahmed Reda (@ahmedreda)']);
});

it('saves the alert switches of every channel shown', function (): void {
    $this->get(route('settings.notifications'));
    $mail = NotificationChannel::query()->sole();
    $telegram = notificationSettingsTelegram();

    $this->put(route('settings.notifications.update'), [
        'channels' => [$mail->id, $telegram->id],
        'events' => [$mail->id => ['lead.created']],
    ])->assertRedirect(route('settings.notifications'))->assertSessionHas('status', 'Your alert settings are saved.');

    expect(NotificationPreference::query()->where('channel_id', $mail->id)->where('event', 'lead.created')->sole()->enabled)->toBeTrue()
        ->and(NotificationPreference::query()->where('channel_id', $mail->id)->where('event', 'appointment.requested')->sole()->enabled)->toBeFalse()
        ->and(NotificationPreference::query()->where('channel_id', $telegram->id)->where('event', 'lead.created')->sole()->enabled)->toBeFalse()
        ->and($telegram->refresh()->load('preferences')->wants(NotificationEvent::LeadCreated))->toBeFalse()
        ->and($this->get(route('settings.notifications'))->getContent())->not->toMatch(notificationSettingsSwitch($telegram));

    $this->put(route('settings.notifications.update'), [
        'channels' => [$telegram->id],
        'events' => [$telegram->id => ['lead.created']],
    ]);

    expect(NotificationPreference::query()->where('channel_id', $telegram->id)->where('event', 'lead.created')->sole()->enabled)->toBeTrue()
        ->and(NotificationPreference::query()->count())->toBe(
            count(NotificationEvent::cases()) + count(array_filter(NotificationEvent::cases(), static fn (NotificationEvent $event): bool => $event->allowsChannel(ChannelType::Telegram))),
        );
    expect($this->get(route('settings.notifications'))->getContent())
        ->toMatch(notificationSettingsSwitch($telegram))
        ->toMatch(notificationSettingsSwitch($mail));
});

it('refuses an alerts form without channels', function (): void {
    $this->put(route('settings.notifications.update'), ['events' => []])
        ->assertInvalid(['channels' => 'The channels field is required.']);

    expect(NotificationPreference::query()->exists())->toBeFalse();
});

it('refuses an event it does not know', function (): void {
    $mail = NotificationChannel::factory()->for($this->owner, 'user')->create();

    $this->put(route('settings.notifications.update'), ['channels' => [$mail->id], 'events' => [$mail->id => ['lead.deleted']]])
        ->assertInvalid(["events.{$mail->id}.0" => 'The selected Event is invalid.']);

    expect(NotificationPreference::query()->exists())->toBeFalse();
});

it('saves the option to hide contact details', function (): void {
    $channel = notificationSettingsTelegram();

    $this->patch(route('settings.notifications.telegram.update', $channel), ['hide_contact_details' => '1'])
        ->assertRedirect(route('settings.notifications'))
        ->assertSessionHas('status', 'Your Telegram options are saved.');
    expect($channel->refresh()->hidesContactDetails())->toBeTrue()
        ->and($channel->chatName())->toBe('Ahmed Reda (@ahmedreda)');

    $this->patch(route('settings.notifications.telegram.update', $channel), []);
    expect($channel->refresh()->hidesContactDetails())->toBeFalse();
});

it('sends a test message in the owner\'s language', function (): void {
    $channel = notificationSettingsTelegram();
    $this->workspace->update(['name' => 'Sara & Co']);
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 5]])]);

    $this->post(route('settings.notifications.telegram.test', $channel))
        ->assertRedirect(route('settings.notifications'))
        ->assertSessionHas('status', 'The test message was sent. Check Telegram.');

    Http::assertSent(fn (Request $request): bool => $request['chat_id'] === '777000111'
        && $request['text'] === 'Test message from Tawasol. New-lead alerts for “Sara &amp; Co” will arrive in this chat.');
});

it('stops the channel when the test message is refused, and says when Telegram is down', function (int $status, string $error, bool $stopsChannel): void {
    $channel = notificationSettingsTelegram();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => false, 'error_code' => $status, 'description' => 'Error'], $status)]);

    $this->post(route('settings.notifications.telegram.test', $channel))
        ->assertRedirect(route('settings.notifications'))
        ->assertSessionHas('error', $error);

    expect($channel->refresh()->enabled)->toBe(! $stopsChannel)
        ->and($channel->disabled_reason)->toBe($stopsChannel ? DisabledReason::Blocked : null);
})->with([
    'the bot is blocked' => [403, 'Telegram refused the message, so alerts are stopped. Unblock the bot, then connect again.', true],
    'Telegram is down' => [502, 'Telegram did not answer. Try again in a few minutes.', false],
]);

it('sends no test message to a stopped chat', function (): void {
    $channel = notificationSettingsTelegram(['enabled' => false, 'disabled_reason' => DisabledReason::Stopped]);
    Http::preventStrayRequests();
    Http::fake();

    $this->post(route('settings.notifications.telegram.test', $channel))->assertSessionHas('error', 'Connect Telegram first.');

    Http::assertNothingSent();
});

it('disconnects Telegram, forgetting the chat but keeping its alert switches', function (): void {
    $this->freezeSecond();
    $channel = notificationSettingsTelegram(['verified_at' => now()]);
    NotificationPreference::factory()->for($channel, 'channel')->create();

    $this->delete(route('settings.notifications.telegram.destroy', $channel))
        ->assertRedirect(route('settings.notifications'))
        ->assertSessionHas('status', 'Telegram is disconnected.');

    expect($channel->refresh())
        ->address->toBeNull()
        ->address_hash->toBeNull()
        ->verified_at->toBeNull()
        ->enabled->toBeFalse()
        ->disabled_reason->toBe(DisabledReason::Disconnected)
        ->and($channel->chatName())->toBeNull()
        ->and($channel->preferences()->count())->toBe(1);
    $this->get(route('settings.notifications'))->assertSeeText('Connect Telegram')->assertDontSeeText('Ahmed Reda');
});

it('treats a mail channel as no Telegram channel', function (): void {
    $mail = NotificationChannel::factory()->for($this->owner, 'user')->create();

    $this->patch(route('settings.notifications.telegram.update', $mail), ['hide_contact_details' => '1'])->assertNotFound();
    $this->delete(route('settings.notifications.telegram.destroy', $mail))->assertNotFound();
    $this->post(route('settings.notifications.telegram.test', $mail))->assertNotFound();

    expect($mail->refresh()->settings)->toBeNull();
});

it('lets only the workspace owner change notification settings', function (string $ability, bool $owner, bool $member): void {
    $channel = notificationSettingsTelegram();
    $arguments = $ability === 'viewAny' || $ability === 'create' ? [NotificationChannel::class] : [$channel];

    expect(Gate::forUser($this->owner)->allows($ability, $arguments))->toBe($owner)
        ->and(Gate::forUser(notificationSettingsMember())->allows($ability, $arguments))->toBe($member);
})->with([
    'view the settings' => ['viewAny', true, true],
    'connect Telegram' => ['create', true, false],
    'change a channel' => ['update', true, false],
    'disconnect' => ['delete', true, false],
]);

it('shows other members the settings read-only and refuses their changes', function (): void {
    $channel = notificationSettingsTelegram();
    $this->get(route('settings.notifications'));
    $mail = NotificationChannel::query()->where('type', ChannelType::Mail)->sole();
    $this->actingAs(notificationSettingsMember());

    $this->get(route('settings.notifications'))
        ->assertOk()
        ->assertSeeText('Only the workspace owner can change these settings.')
        ->assertDontSeeText('Save alerts')
        ->assertDontSeeText('Send test message');
    $this->put(route('settings.notifications.update'), ['channels' => [$mail->id]])->assertForbidden();
    $this->post(route('settings.notifications.telegram.store'))->assertForbidden();
    $this->patch(route('settings.notifications.telegram.update', $channel), ['hide_contact_details' => '1'])->assertForbidden();
    $this->delete(route('settings.notifications.telegram.destroy', $channel))->assertForbidden();

    expect(NotificationPreference::query()->exists())->toBeFalse()
        ->and(NotificationConnectionToken::query()->exists())->toBeFalse()
        ->and($channel->refresh()->isConnectedTelegram())->toBeTrue();
});

it('keeps Telegram channels inside their workspace', function (): void {
    Http::preventStrayRequests();
    Http::fake();

    workspaceIsolation(fn (): NotificationChannel => NotificationChannel::factory()->telegram()->create(['settings' => ['chat_name' => 'Isolated Chat']]))
        ->list(route('settings.notifications'), fn (): string => 'Isolated Chat')
        ->update(fn (NotificationChannel $channel): string => route('settings.notifications.telegram.update', $channel), ['hide_contact_details' => '1'], 'PATCH')
        ->update(fn (NotificationChannel $channel): string => route('settings.notifications.telegram.test', $channel), [], 'POST')
        ->delete(fn (NotificationChannel $channel): string => route('settings.notifications.telegram.destroy', $channel))
        ->assert();

    workspaceIsolation(fn (): NotificationChannel => NotificationChannel::factory()->telegram()->create(['settings' => ['chat_name' => 'Isolated Chat']]))
        ->list(route('settings.notifications.telegram.show'), fn (): string => 'Isolated Chat')
        ->assert();

    Http::assertNothingSent();
});

it('keeps alert switches inside their workspace', function (): void {
    workspaceIsolation(fn (): NotificationChannel => NotificationChannel::factory()->create())
        ->update(fn (): string => route('settings.notifications.update'), fn (NotificationChannel $channel): array => ['channels' => [$channel->id], 'events' => []])
        ->assert();

    expect(NotificationPreference::withoutWorkspaceScope()->exists())->toBeFalse();
});
