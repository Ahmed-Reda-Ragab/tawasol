<?php

declare(strict_types=1);

use App\Modules\Crm\DTOs\IntakeAppointment;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Mail\AppointmentRequestedMail;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\IntakeSubmissions;

beforeEach(function (): void {
    config([
        'services.telegram.bot_token' => '123456:TEST-BOT-TOKEN',
        'services.telegram.bot_username' => 'TawasolTestBot',
    ]);
    $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00:00', 'UTC'));
});

/**
 * The current workspace, its owner reading English, and the owner's connected Telegram chat.
 *
 * @return array{0: Workspace, 1: NotificationChannel}
 */
function appointmentAlertsChannel(): array
{
    $workspace = enterWorkspace();
    $workspace->owner->forceFill(['locale' => 'en'])->save();
    $channel = NotificationChannel::factory()->for($workspace->owner, 'user')->telegram('777000111')
        ->create(['settings' => ['hide_contact_details' => false, 'chat_name' => 'Ahmed']]);

    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 42]]),
    ]);

    return [$workspace, $channel];
}

/**
 * An appointment request for Saturday afternoon recorded through the intake on "Nour Clinic".
 */
function appointmentAlertsRecord(bool $sensitive = false): Appointment
{
    $website = Website::factory()->create(['name' => 'Nour Clinic']);

    IntakeSubmissions::record($website, [
        'formType' => 'appointment',
        'answers' => [
            ['key' => 'name', 'label' => 'الاسم', 'value' => 'سارة أحمد', 'type' => 'text'],
            ['key' => 'phone', 'label' => 'رقم الهاتف', 'value' => '01012345678', 'type' => 'phone'],
            ['key' => 'preferred_day', 'label' => 'اليوم المفضل', 'value' => '2027-01-09', 'type' => 'date'],
            ['key' => 'time_preference', 'label' => 'الوقت المفضل', 'value' => 'afternoon', 'type' => 'choice'],
            ['key' => 'notes', 'label' => 'ملاحظات', 'value' => 'Back pain since last week.', 'type' => 'textarea'],
        ],
        'message' => null,
        'appointment' => new IntakeAppointment('2027-01-09', 'afternoon', null, 'Back pain since last week.', 'Africa/Cairo', $sensitive),
    ]);

    return Appointment::query()->sole();
}

it('alerts the owner about an appointment request by email and Telegram, not as a new lead', function (): void {
    [, $channel] = appointmentAlertsChannel();
    Mail::fake();

    $appointment = appointmentAlertsRecord();

    expect(NotificationDelivery::query()->pluck('event')->all())->toEqual([NotificationEvent::AppointmentRequested, NotificationEvent::AppointmentRequested])
        ->and(NotificationDelivery::query()->pluck('subject_id')->unique()->all())->toEqual([$appointment->id]);
    Mail::assertNotSent(NewLeadMail::class);
    Mail::assertSent(AppointmentRequestedMail::class, function (AppointmentRequestedMail $mail) use ($appointment): bool {
        $mail->assertSeeInOrderInHtml(['New appointment request', 'Requested time', 'Saturday, January 9, 2027 · Afternoon', 'Nour Clinic', 'سارة أحمد', '01012345678', 'Back pain since last week.', 'Open the appointment'], false);

        return $mail->envelope()->subject === 'Appointment request: سارة أحمد, Saturday, January 9, 2027 · Afternoon'
            && str_contains($mail->render(), route('appointments.show', $appointment->id));
    });
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['chat_id'] === $channel->address
        && str_contains($request['text'], '<b>New appointment request</b>')
        && str_contains($request['text'], 'Nour Clinic')
        && str_contains($request['text'], 'Saturday, January 9, 2027 · Afternoon')
        && str_contains($request['text'], '01012345678')
        && str_contains($request['text'], 'Back pain since last week.')
        && str_contains($request['text'], route('appointments.show', $appointment->id)));
});

it('keeps a health website request to the name and the requested time in every alert', function (): void {
    appointmentAlertsChannel();
    Mail::fake();

    appointmentAlertsRecord(sensitive: true);

    Mail::assertSent(AppointmentRequestedMail::class, function (AppointmentRequestedMail $mail): bool {
        $html = $mail->render();

        return str_contains($html, 'سارة أحمد')
            && str_contains($html, 'Saturday, January 9, 2027 · Afternoon')
            && str_contains($html, 'This website handles health information')
            && ! str_contains($html, 'Back pain')
            && ! str_contains($html, '01012345678');
    });
    Http::assertSent(fn (Request $request): bool => str_contains($request['text'], 'سارة أحمد')
        && str_contains($request['text'], 'Saturday, January 9, 2027 · Afternoon')
        && str_contains($request['text'], 'Other details are kept private.')
        && ! str_contains($request['text'], 'Back pain')
        && ! str_contains($request['text'], '01012345678')
        && ! str_contains($request['text'], 'Nour Clinic'));
});

it('sends no appointment alert to a channel that turned appointment requests off', function (): void {
    [, $channel] = appointmentAlertsChannel();
    Mail::fake();
    NotificationPreference::query()->create(['channel_id' => $channel->id, 'event' => NotificationEvent::AppointmentRequested, 'enabled' => false]);

    appointmentAlertsRecord();

    Http::assertNothingSent();
    Mail::assertSent(AppointmentRequestedMail::class);
    expect(NotificationDelivery::query()->where('channel_id', $channel->id)->exists())->toBeFalse();
});
