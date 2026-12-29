<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Crm\Actions\ChangeLeadStatus;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Events\LeadFollowUpDue;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Actions\DeliverNotification;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Mail\FollowUpDueMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Telegram\FollowUpDueMessage;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00:00', 'UTC'));
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['locale' => 'ar', 'timezone' => 'Asia/Riyadh'])->save();
    config([
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
    ]);
});

/**
 * A lead of the current workspace whose follow-up came five minutes ago.
 */
function followUpRemindersLead(string $name = 'Omar Client'): Lead
{
    return Lead::factory()->create([
        'contact_id' => Contact::factory()->create(['name' => $name, 'email' => 'omar@example.com', 'phone' => '010 1234 5678'])->id,
        'next_follow_up_at' => CarbonImmutable::parse('2026-12-29 09:55:00', 'UTC'),
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function followUpRemindersSummary(array $overrides = []): LeadSummary
{
    return new LeadSummary(...[
        'id' => '01JLEAD0000000000000000000',
        'formType' => 'contact',
        'status' => 'contacted',
        'contactName' => 'Omar Client',
        'email' => 'omar@example.com',
        'phone' => '010 1234 5678',
        'phoneE164' => '+201012345678',
        'message' => null,
        'answers' => [],
        'websiteId' => null,
        'createdAt' => CarbonImmutable::parse('2026-12-20 08:00:00', 'UTC'),
        'locale' => 'en',
        'nextFollowUpAt' => CarbonImmutable::parse('2026-12-29 09:55:00', 'UTC'),
        ...$overrides,
    ]);
}

it('emails the owner in their language once per follow-up time', function (): void {
    Mail::fake();
    $lead = followUpRemindersLead();
    app(CurrentWorkspace::class)->forget();

    $this->artisan('crm:follow-ups-due')->assertSuccessful();
    LeadFollowUpDue::dispatch($lead->id, $this->workspace->id, '2026-12-29T09:55:00+00:00');

    Mail::assertSentCount(1);
    Mail::assertSent(FollowUpDueMail::class, fn (FollowUpDueMail $mail): bool => $mail->locale === 'ar'
        && $mail->hasTo($this->workspace->owner->email)
        && $mail->lead->id === $lead->id);

    enterWorkspace($this->workspace);
    $delivery = NotificationDelivery::query()->sole();
    expect($delivery)
        ->event->toBe(NotificationEvent::FollowUpDue)
        ->status->toBe(DeliveryStatus::Sent)
        ->idempotency_key->toBe("followup.due:{$lead->id}:{$delivery->channel_id}:2026-12-29T09:55:00+00:00");

    // The owner sets a new time, which is reminded of when it comes.
    $lead->forceFill(['next_follow_up_at' => CarbonImmutable::parse('2026-12-29 10:30:00', 'UTC'), 'follow_up_reminded_at' => null])->save();
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:31:00', 'UTC'));
    app(CurrentWorkspace::class)->forget();

    $this->artisan('crm:follow-ups-due')->assertSuccessful();

    Mail::assertSentCount(2);
});

it('sends the reminder to Telegram when the chat is connected', function (): void {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 42]])]);
    NotificationChannel::factory()->for($this->workspace->owner, 'user')->telegram('777000111')->create();
    followUpRemindersLead();
    app(CurrentWorkspace::class)->forget();

    $this->artisan('crm:follow-ups-due')->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request['chat_id'] === '777000111'
        && str_contains((string) $request['text'], 'حان وقت المتابعة')
        && str_contains((string) $request['text'], 'Omar Client'));
});

it('sends nothing to a channel that turned follow-up reminders off', function (): void {
    Mail::fake();
    $this->actingAs($this->workspace->owner);
    $this->get(route('settings.notifications'))->assertOk()->assertSeeText('تذكير بالمتابعة');
    $mail = NotificationChannel::query()->sole();

    $this->put(route('settings.notifications.update'), [
        'channels' => [$mail->id],
        'events_shown' => ['lead.created', 'followup.due'],
        'events' => [$mail->id => ['lead.created']],
    ])->assertRedirect(route('settings.notifications'));

    expect(NotificationPreference::query()->where('event', 'followup.due')->sole()->enabled)->toBeFalse()
        ->and(NotificationPreference::query()->where('event', 'lead.created')->sole()->enabled)->toBeTrue();

    followUpRemindersLead();
    app(CurrentWorkspace::class)->forget();
    $this->artisan('crm:follow-ups-due')->assertSuccessful();

    Mail::assertNothingSent();
    expect(NotificationDelivery::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('skips a reminder whose follow-up was cleared, moved or closed before it went out', function (Closure $change, string $reason): void {
    Queue::fake();
    Mail::fake();
    $lead = followUpRemindersLead();
    app(CurrentWorkspace::class)->forget();
    $this->artisan('crm:follow-ups-due')->assertSuccessful();
    enterWorkspace($this->workspace);
    $delivery = NotificationDelivery::query()->sole();

    $change($lead, $this->workspace->owner);
    app(DeliverNotification::class)->handle($delivery->id, 1);

    expect($delivery->refresh())->status->toBe(DeliveryStatus::Skipped)->last_error->toBe($reason);
    Mail::assertNothingSent();
})->with([
    'cleared' => [fn (Lead $lead): bool => $lead->update(['next_follow_up_at' => null]), 'The follow-up was cleared.'],
    'moved' => [fn (Lead $lead): bool => $lead->update(['next_follow_up_at' => now()->addDay()]), 'The follow-up was moved.'],
    'won' => [fn (Lead $lead, $owner): mixed => app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Won, $owner), 'The follow-up was cleared.'],
]);

it('writes the reminder email with the follow-up time in the owner\'s time zone, escaping the contact', function (): void {
    $html = (new FollowUpDueMail(followUpRemindersSummary(['contactName' => '<b>Omar</b>']), 'Sara Studio', 'Asia/Riyadh'))->locale('en')->render();
    $mail = (new FollowUpDueMail(followUpRemindersSummary(), null, 'Asia/Riyadh'))->locale('en');

    expect($mail->envelope()->subject)->toBe('Follow up with Omar Client')
        ->and($html)->toContain('Time to follow up')
        ->toContain('12:55')
        ->toContain('Contacted')
        ->toContain('Sara Studio')
        ->toContain('&lt;b&gt;Omar&lt;/b&gt;')
        ->not->toContain('<b>Omar</b>')
        ->toContain(route('leads.show', '01JLEAD0000000000000000000'));

    $arabic = (new FollowUpDueMail(followUpRemindersSummary(), null, 'Asia/Riyadh'))->locale('ar');
    expect($arabic->envelope()->subject)->toBe('موعد متابعة Omar Client')
        ->and($arabic->render())->toContain('حان وقت المتابعة')->toContain('تم التواصل');
});

it('keeps the Telegram reminder short and leaves contact details out when asked', function (): void {
    $shown = (new FollowUpDueMessage(followUpRemindersSummary(['contactName' => 'Omar <i>x</i>']), Locale::English, 'Asia/Riyadh', false))->html();
    $hidden = (new FollowUpDueMessage(followUpRemindersSummary(), Locale::English, 'Asia/Riyadh', true))->html();

    expect($shown)->toContain('<b>Time to follow up</b>')
        ->toContain('Omar &lt;i&gt;x&lt;/i&gt;')
        ->toContain('omar@example.com')
        ->toContain('12:55')
        ->toContain(route('leads.show', '01JLEAD0000000000000000000'))
        ->and($hidden)->not->toContain('omar@example.com')->not->toContain('1234');
});
