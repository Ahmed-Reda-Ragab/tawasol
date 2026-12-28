<?php

declare(strict_types=1);

use App\Modules\Notifications\Actions\IssueTelegramLink;
use App\Modules\Notifications\Console\TelegramPollCommand;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationConnectionToken;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    config([
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
        'services.telegram.webhook_secret' => 'webhook-secret_1',
    ]);
});

/**
 * A workspace whose owner reads the dashboard in the given language.
 */
function telegramConnectionWorkspace(string $ownerLocale = 'en', string $name = 'Sara Studio'): Workspace
{
    $workspace = Workspace::factory()->create(['name' => $name]);
    $workspace->owner->forceFill(['locale' => $ownerLocale])->save();

    return $workspace;
}

/**
 * The plain token of a new connection link issued to the workspace's owner.
 */
function telegramConnectionToken(Workspace $workspace): string
{
    $link = app(CurrentWorkspace::class)->runAs(
        $workspace->toContext(),
        fn (): string => app(IssueTelegramLink::class)->handle($workspace->owner),
    );

    return Str::after($link, '?start=');
}

/**
 * A private message to the bot, as Telegram sends it.
 *
 * @param  array<string, mixed>  $from
 * @return array<string, mixed>
 */
function telegramConnectionMessage(string $text, int $chatId = 555000111, array $from = [], string $chatType = 'private'): array
{
    return [
        'update_id' => fake()->unique()->numberBetween(1, 900000000),
        'message' => [
            'message_id' => 7,
            'from' => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Ahmed', 'last_name' => 'Reda', 'username' => 'ahmedreda', 'language_code' => 'en', ...$from],
            'chat' => ['id' => $chatId, 'type' => $chatType, 'first_name' => 'Ahmed'],
            'date' => 1798450000,
            'text' => $text,
        ],
    ];
}

/**
 * The bot's own membership in a private chat changed (blocked: "kicked").
 *
 * @return array<string, mixed>
 */
function telegramConnectionMembership(int $chatId, string $status): array
{
    return [
        'update_id' => fake()->unique()->numberBetween(1, 900000000),
        'my_chat_member' => [
            'chat' => ['id' => $chatId, 'type' => 'private', 'first_name' => 'Ahmed'],
            'from' => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Ahmed'],
            'date' => 1798450000,
            'old_chat_member' => ['user' => ['id' => 1, 'is_bot' => true, 'first_name' => 'Tawasol'], 'status' => 'member'],
            'new_chat_member' => ['user' => ['id' => 1, 'is_bot' => true, 'first_name' => 'Tawasol'], 'status' => $status],
        ],
    ];
}

/**
 * Posts an update to the webhook the way Telegram does.
 *
 * @param  array<string, mixed>  $update
 * @return TestResponse<Response>
 */
function telegramConnectionWebhook(array $update, ?string $secret = 'webhook-secret_1'): TestResponse
{
    return test()->postJson(route('telegram.webhook'), $update, $secret !== null ? ['X-Telegram-Bot-Api-Secret-Token' => $secret] : []);
}

/**
 * @return Collection<int, NotificationChannel>
 */
function telegramConnectionChannels(): Collection
{
    return NotificationChannel::withoutWorkspaceScope()->where('type', ChannelType::Telegram)->get();
}

it('makes a one-time link whose token is stored only as its SHA-256 hash', function (): void {
    $this->freezeSecond();
    $workspace = telegramConnectionWorkspace();

    $link = app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): string => app(IssueTelegramLink::class)->handle($workspace->owner));

    expect($link)->toMatch('~^https://t\.me/TawasolTestBot\?start=[A-Za-z0-9_-]{43}$~');
    $token = Str::after($link, '?start=');
    $stored = NotificationConnectionToken::withoutWorkspaceScope()->sole();
    expect($stored)
        ->workspace_id->toBe($workspace->id)
        ->user_id->toBe($workspace->owner_id)
        ->token_hash->toBe(hash('sha256', $token))
        ->consumed_at->toBeNull()
        ->and($stored->expires_at->equalTo(now()->addMinutes(15)))->toBeTrue()
        ->and(array_map(strval(...), array_filter($stored->getAttributes())))->not->toContain($token);
});

it('keeps only the newest link of a member working', function (): void {
    $workspace = telegramConnectionWorkspace();
    $first = telegramConnectionToken($workspace);
    $second = telegramConnectionToken($workspace);

    telegramConnectionWebhook(telegramConnectionMessage("/start {$first}"))
        ->assertOk()
        ->assertJsonPath('text', __('notifications.telegram.bot.invalid_link', [], 'en'));

    telegramConnectionWebhook(telegramConnectionMessage("/start {$second}"))
        ->assertJsonPath('text', __('notifications.telegram.bot.connected', ['workspace' => 'Sara Studio'], 'en'));
    expect(NotificationConnectionToken::withoutWorkspaceScope()->count())->toBe(1);
});

it('links the chat to the workspace and member that asked, and confirms in their language', function (string $ownerLocale, string $expected): void {
    $this->freezeSecond();
    $other = telegramConnectionWorkspace(name: 'Other Studio');
    telegramConnectionToken($other);
    $workspace = telegramConnectionWorkspace($ownerLocale);
    $token = telegramConnectionToken($workspace);

    $response = telegramConnectionWebhook(telegramConnectionMessage("/start {$token}"));

    $response->assertOk()->assertExactJson([
        'method' => 'sendMessage',
        'chat_id' => '555000111',
        'text' => $expected,
        'parse_mode' => 'HTML',
        'link_preview_options' => ['is_disabled' => true],
    ]);
    $channel = telegramConnectionChannels()->sole();
    expect($channel)
        ->workspace_id->toBe($workspace->id)
        ->user_id->toBe($workspace->owner_id)
        ->address->toBe('555000111')
        ->address_hash->toBe(NotificationChannel::chatHash('555000111'))
        ->enabled->toBeTrue()
        ->disabled_reason->toBeNull()
        ->and($channel->verified_at?->equalTo(now()))->toBeTrue()
        ->and($channel->chatName())->toBe('Ahmed Reda (@ahmedreda)')
        ->and($channel->hidesContactDetails())->toBeFalse()
        ->and(NotificationConnectionToken::withoutWorkspaceScope()->where('workspace_id', $workspace->id)->sole()->consumed_at)->not->toBeNull()
        ->and(NotificationConnectionToken::withoutWorkspaceScope()->where('workspace_id', $other->id)->sole()->consumed_at)->toBeNull();
})->with([
    'English owner' => ['en', 'Connected. New-lead alerts for “Sara Studio” will arrive in this chat. To stop them, send /stop, or disconnect Telegram in Tawasol under Settings → Notifications.'],
    'Arabic owner' => ['ar', 'تم الربط. ستصل تنبيهات العملاء المحتملين الجدد لمساحة العمل «Sara Studio» إلى هذه المحادثة. لإيقافها أرسل /stop، أو ألغِ ربط تيليجرام من الإعدادات ← الإشعارات في تواصل.'],
]);

it('refuses an expired, used or wrong token politely and links nothing', function (string $case): void {
    $workspace = telegramConnectionWorkspace();
    $token = telegramConnectionToken($workspace);

    $sent = match ($case) {
        'expired' => (function () use ($token): string {
            $this->travel(15)->minutes();

            return $token;
        })(),
        'used' => (function () use ($token): string {
            telegramConnectionWebhook(telegramConnectionMessage("/start {$token}", chatId: 999000111));

            return $token;
        })(),
        'wrong' => Str::random(43),
        'malformed' => '<b>not-a-token</b>',
    };

    telegramConnectionWebhook(telegramConnectionMessage("/start {$sent}", from: ['language_code' => 'ar']))
        ->assertOk()
        ->assertJsonPath('chat_id', '555000111')
        ->assertJsonPath('text', 'انتهت صلاحية هذا الرابط أو سبق استخدامه. افتح الإعدادات ← الإشعارات في تواصل واضغط «ربط تيليجرام» للحصول على رابط جديد.');

    expect(telegramConnectionChannels()->where('address', '555000111'))->toBeEmpty();
})->with(['expired', 'used', 'wrong', 'malformed']);

it('explains how to connect when there is no token, in the sender\'s language', function (string $text, string $languageCode, string $expected): void {
    telegramConnectionWebhook(telegramConnectionMessage($text, from: ['language_code' => $languageCode]))
        ->assertOk()
        ->assertJsonPath('text', $expected);

    expect(telegramConnectionChannels())->toBeEmpty();
})->with([
    '/start in English' => ['/start', 'en-US', 'Welcome to Tawasol alerts. To get new-lead alerts here, open Settings → Notifications in your Tawasol dashboard and press “Connect Telegram”.'],
    'other text in Arabic' => ['مرحبا', 'ar', 'يرسل هذا البوت تنبيهات تواصل فقط ولا يقرأ الردود. أدِر تنبيهاتك من الإعدادات ← الإشعارات في تواصل.'],
    'an unknown language falls back to Arabic' => ['hello', 'de', 'يرسل هذا البوت تنبيهات تواصل فقط ولا يقرأ الردود. أدِر تنبيهاتك من الإعدادات ← الإشعارات في تواصل.'],
]);

it('keeps the options and alerts of a channel that connects again', function (): void {
    $workspace = telegramConnectionWorkspace();
    $channel = app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($workspace): NotificationChannel {
        $channel = NotificationChannel::factory()->for($workspace->owner, 'user')->telegram('111222333')->stopped(DisabledReason::Blocked)
            ->create(['settings' => ['hide_contact_details' => true, 'chat_name' => 'Old chat']]);
        NotificationPreference::factory()->for($channel, 'channel')->create();

        return $channel;
    });

    telegramConnectionWebhook(telegramConnectionMessage('/start '.telegramConnectionToken($workspace)))->assertOk();

    expect(telegramConnectionChannels()->sole())
        ->id->toBe($channel->id)
        ->address->toBe('555000111')
        ->enabled->toBeTrue()
        ->disabled_reason->toBeNull()
        ->disabled_at->toBeNull()
        ->and(telegramConnectionChannels()->sole()->hidesContactDetails())->toBeTrue()
        ->and(NotificationPreference::withoutWorkspaceScope()->sole()->enabled)->toBeFalse();
});

it('only accepts updates that carry the webhook secret', function (?string $secret, int $status): void {
    $token = telegramConnectionToken(telegramConnectionWorkspace());

    telegramConnectionWebhook(telegramConnectionMessage("/start {$token}"), $secret)->assertStatus($status);

    expect(telegramConnectionChannels())->toBeEmpty()
        ->and(NotificationConnectionToken::withoutWorkspaceScope()->sole()->consumed_at)->toBeNull();
})->with([
    'no header' => [null, 403],
    'a wrong secret' => ['webhook-secret_2', 403],
    'an empty secret' => ['', 403],
]);

it('has no webhook while no secret is configured', function (): void {
    config(['services.telegram.webhook_secret' => null]);

    telegramConnectionWebhook(telegramConnectionMessage('/start'), '')->assertNotFound();
});

it('serves the webhook without a session, cookies or CSRF', function (): void {
    $response = telegramConnectionWebhook(telegramConnectionMessage('/start'));

    $response->assertOk();
    expect($response->headers->getCookies())->toBe([])
        ->and(Route::getRoutes()->getByName('telegram.webhook')?->gatherMiddleware())->not->toContain('web');
});

it('reports an update that fails and still acknowledges it, so later updates are not held up', function (): void {
    $token = telegramConnectionToken(telegramConnectionWorkspace());
    Exceptions::fake();
    $this->mock(WorkspaceResolver::class)->shouldReceive('find')->andThrow(new RuntimeException('Database is down.'));

    telegramConnectionWebhook(telegramConnectionMessage("/start {$token}"))->assertNoContent();

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'Database is down.');
    expect(telegramConnectionChannels())->toBeEmpty();
});

it('ignores group chats', function (): void {
    $token = telegramConnectionToken(telegramConnectionWorkspace());

    telegramConnectionWebhook(telegramConnectionMessage("/start {$token}", chatId: -100200300, chatType: 'group'))->assertNoContent();

    expect(telegramConnectionChannels())->toBeEmpty()
        ->and(NotificationConnectionToken::withoutWorkspaceScope()->sole()->consumed_at)->toBeNull();
});

it('handles an update Telegram sends again only once', function (): void {
    $update = telegramConnectionMessage('/start '.telegramConnectionToken(telegramConnectionWorkspace()));

    telegramConnectionWebhook($update)->assertJsonPath('method', 'sendMessage');
    telegramConnectionWebhook($update)->assertNoContent();

    expect(telegramConnectionChannels())->toHaveCount(1);
});

it('stops every channel of the chat on /stop and says so in the owner\'s language', function (): void {
    $this->freezeSecond();
    $first = telegramConnectionWorkspace('ar');
    $second = telegramConnectionWorkspace('en');
    foreach ([$first, $second] as $workspace) {
        app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): NotificationChannel => NotificationChannel::factory()->for($workspace->owner, 'user')->telegram('555000111')->create());
    }
    $otherChat = app(CurrentWorkspace::class)->runAs($second->toContext(), fn (): NotificationChannel => NotificationChannel::factory()->telegram('888000111')->create());

    telegramConnectionWebhook(telegramConnectionMessage('/stop'))
        ->assertOk()
        ->assertJsonPath('text', 'أُوقفت التنبيهات لهذه المحادثة. لتصلك من جديد، اربط تيليجرام من الإعدادات ← الإشعارات في تواصل.');

    $stopped = telegramConnectionChannels()->where('address', '555000111');
    expect($stopped)->toHaveCount(2)
        ->and($stopped->every(fn (NotificationChannel $channel): bool => ! $channel->enabled
            && $channel->disabled_reason === DisabledReason::Stopped
            && $channel->disabled_at?->equalTo(now()) === true))->toBeTrue()
        ->and($otherChat->refresh()->enabled)->toBeTrue();
});

it('stops the chat\'s channels when the owner blocks the bot', function (): void {
    $workspace = enterWorkspace(telegramConnectionWorkspace());
    $channel = NotificationChannel::factory()->telegram('555000111')->create();

    telegramConnectionWebhook(telegramConnectionMembership(555000111, 'kicked'))->assertNoContent();

    expect($channel->refresh())
        ->enabled->toBeFalse()
        ->disabled_reason->toBe(DisabledReason::Blocked)
        ->address->toBe('555000111');
});

it('leaves the channel alone when the bot is unblocked', function (): void {
    enterWorkspace(telegramConnectionWorkspace());
    $channel = NotificationChannel::factory()->telegram('555000111')->create();

    telegramConnectionWebhook(telegramConnectionMembership(555000111, 'member'))->assertNoContent();

    expect($channel->refresh()->enabled)->toBeTrue();
});

it('handles waiting updates once with telegram:poll --once and sends the replies', function (): void {
    Http::preventStrayRequests();
    $token = telegramConnectionToken(telegramConnectionWorkspace());
    $update = [...telegramConnectionMessage("/start {$token}"), 'update_id' => 4100];
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/getUpdates' => Http::sequence()
            ->push(['ok' => true, 'result' => [$update]])
            ->push(['ok' => true, 'result' => []]),
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 9]]),
    ]);

    $this->artisan('telegram:poll', ['--once' => true])->assertSuccessful();
    $this->artisan('telegram:poll', ['--once' => true])->assertSuccessful();

    expect(telegramConnectionChannels()->sole()->address)->toBe('555000111')
        ->and(Cache::get(TelegramPollCommand::OFFSET_KEY))->toBe(4101);
    Http::assertSentInOrder([
        fn (Request $request): bool => str_ends_with($request->url(), '/getUpdates') && $request['timeout'] === 0 && ! isset($request['offset']),
        fn (Request $request): bool => str_ends_with($request->url(), '/sendMessage')
            && $request['chat_id'] === '555000111'
            && $request['parse_mode'] === 'HTML'
            && str_starts_with($request['text'], 'Connected.'),
        fn (Request $request): bool => str_ends_with($request->url(), '/getUpdates') && $request['offset'] === 4101,
    ]);
});

it('tells the developer when polling cannot start', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/getUpdates' => Http::response(['ok' => false, 'error_code' => 409, 'description' => 'Conflict: can\'t use getUpdates method while webhook is active'], 409),
    ]);

    $this->artisan('telegram:poll', ['--once' => true])
        ->expectsOutputToContain('Telegram getUpdates failed (409)')
        ->expectsOutputToContain('php artisan telegram:set-webhook --remove')
        ->assertFailed();

    config(['services.telegram.bot_token' => null]);
    $this->artisan('telegram:poll', ['--once' => true])->expectsOutputToContain('TELEGRAM_BOT_TOKEN')->assertFailed();
});

it('registers the webhook with its secret, or removes it', function (): void {
    Http::preventStrayRequests();
    config(['app.url' => 'https://app.tawasol.test']);
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/setWebhook' => Http::response(['ok' => true, 'result' => true]),
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/deleteWebhook' => Http::response(['ok' => true, 'result' => true]),
    ]);

    $this->artisan('telegram:set-webhook')->expectsOutputToContain('https://app.tawasol.test/telegram/webhook')->assertSuccessful();
    $this->artisan('telegram:set-webhook', ['--remove' => true])->assertSuccessful();

    Http::assertSentInOrder([
        fn (Request $request): bool => str_ends_with($request->url(), '/setWebhook')
            && $request['url'] === 'https://app.tawasol.test/telegram/webhook'
            && $request['secret_token'] === 'webhook-secret_1'
            && $request['allowed_updates'] === ['message', 'my_chat_member'],
        fn (Request $request): bool => str_ends_with($request->url(), '/deleteWebhook'),
    ]);
});

it('refuses to register a webhook Telegram could not use', function (array $settings, string $error): void {
    Http::preventStrayRequests();
    config(['app.url' => 'https://app.tawasol.test', ...$settings]);

    $this->artisan('telegram:set-webhook')->expectsOutputToContain($error)->assertFailed();

    Http::assertNothingSent();
})->with([
    'no HTTPS' => [['app.url' => 'http://localhost:8000'], 'Telegram only posts to HTTPS addresses'],
    'no secret' => [['services.telegram.webhook_secret' => null], 'Set TELEGRAM_WEBHOOK_SECRET'],
    'a secret Telegram refuses' => [['services.telegram.webhook_secret' => 'has spaces!'], 'Set TELEGRAM_WEBHOOK_SECRET'],
    'no bot' => [['services.telegram.bot_token' => null], 'Set TELEGRAM_BOT_TOKEN'],
]);
