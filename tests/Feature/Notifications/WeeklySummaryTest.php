<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Analytics\Models\SiteDailyStat;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Actions\QueueDeliveries;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Mail\WeeklySummaryMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Models\Website;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DirectoryProfessionals;

beforeEach(function (): void {
    Mail::fake();
    // Thursday; the next Sunday is 3 January 2027, 9:00 in Riyadh being 6:00 UTC.
    $this->travelTo(CarbonImmutable::parse('2026-12-31 10:00:00', 'UTC'));
    $this->website = DirectoryProfessionals::create('weekly-site', null);
});

function weeklyVisits(Website $website, string $date, int $visits): void
{
    DirectoryProfessionals::inWorkspace($website, static fn () => SiteDailyStat::factory()->create([
        'website_id' => $website->id, 'date' => $date, 'visits' => $visits,
    ]));
}

function weeklyRunAt(string $utc): void
{
    test()->travelTo(CarbonImmutable::parse($utc, 'UTC'));
    test()->artisan('notifications:weekly-summary')->assertSuccessful();
}

it('emails last week against the week before, once, on Sunday morning in the owner\'s time zone', function (): void {
    User::query()->update(['timezone' => 'Asia/Riyadh', 'locale' => 'ar']);
    weeklyVisits($this->website, '2026-12-29', 12);
    weeklyVisits($this->website, '2026-12-22', 5);

    weeklyRunAt('2027-01-03 05:30:00');
    Mail::assertNothingSent();

    weeklyRunAt('2027-01-03 06:00:00');
    weeklyRunAt('2027-01-03 07:00:00');

    Mail::assertSentCount(1);
    Mail::assertSent(WeeklySummaryMail::class, static fn (WeeklySummaryMail $mail): bool => $mail->locale === 'ar'
        && $mail->summary->visits === 12
        && $mail->summary->previousVisits === 5
        && str_contains($mail->render(), 'أسبوعك بالأرقام'));

    weeklyVisits($this->website, '2027-01-05', 1);
    weeklyRunAt('2027-01-10 06:00:00');
    Mail::assertSentCount(2);
});

it('is not sent without visits in four weeks, without a published website, or when turned off', function (string $case): void {
    User::query()->update(['timezone' => 'UTC']);
    weeklyVisits($this->website, $case === 'quiet' ? '2026-12-01' : '2026-12-30', 3);

    match ($case) {
        'offline' => DirectoryProfessionals::inWorkspace($this->website, fn () => app(UnpublishWebsite::class)->handle($this->website->refresh())),
        'off' => DirectoryProfessionals::inWorkspace($this->website, static function (): void {
            NotificationChannel::factory()->create(['user_id' => User::query()->sole()->id])
                ->preferences()->create(['event' => NotificationEvent::WeeklySummary, 'enabled' => false]);
        }),
        default => null,
    };

    weeklyRunAt('2027-01-03 09:00:00');

    Mail::assertNothingSent();
})->with(['quiet', 'offline', 'off']);

it('goes to Telegram with the figures and a tip about what waits', function (): void {
    config(['services.telegram.bot_token' => '123456:TEST-BOT-TOKEN', 'services.telegram.bot_username' => 'TawasolTestBot']);
    Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 7]])]);
    User::query()->update(['locale' => 'en']);
    weeklyVisits($this->website, '2026-12-30', 1234);

    DirectoryProfessionals::inWorkspace($this->website, function (): void {
        NotificationChannel::factory()->telegram()->create(['user_id' => User::query()->sole()->id]);
        Lead::factory()->create(['status' => 'contacted', 'next_follow_up_at' => now()->subDay()]);
        app(QueueDeliveries::class)->handle(NotificationEvent::WeeklySummary, $this->website->workspace_id, '2027-01-03');
        expect(NotificationDelivery::query()->where('status', 'sent')->count())->toBeGreaterThan(0);
    });

    Http::assertSent(static fn ($request): bool => str_contains((string) $request['text'], '1,234')
        && str_contains((string) $request['text'], 'overdue follow-ups'));
});
