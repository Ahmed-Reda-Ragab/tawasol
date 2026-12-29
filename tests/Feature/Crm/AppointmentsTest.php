<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Mail\AppointmentVisitorMail;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use App\Modules\Profile\Models\Location;
use App\Modules\Sites\Models\Website;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/*
 * The owner's side of appointment requests (P3-16, S13-05): the list, one appointment, and
 * the decisions: confirm with a date and time (an email with a calendar file, or a
 * pre-filled WhatsApp message), propose another time, decline, completed, no-show and
 * cancelled. Every decision goes on the lead's timeline.
 */

beforeEach(function (): void {
    Carbon::setTestNow('2027-01-04 09:00:00');
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * A morning appointment asked for Saturday 2027-01-09 by Mona, an Arabic-speaking visitor
 * with an email and a WhatsApp number, from a website named "Nile Clinic".
 *
 * @param  array<string, mixed>  $attributes
 */
function ownerAppointment(array $attributes = [], ?Contact $contact = null): Appointment
{
    $contact ??= Contact::factory()->create(['name' => 'منى سالم', 'email' => 'mona@example.com', 'phone' => '01012345678', 'phone_e164' => '+201012345678', 'locale' => 'ar']);
    $lead = Lead::factory()->create([
        'contact_id' => $contact->id,
        'website_id' => Website::factory()->create(['name' => 'Nile Clinic'])->id,
        'origin' => 'appointment',
        'form_type' => 'appointment',
        'message' => null,
    ]);

    return Appointment::factory()->create(['lead_id' => $lead->id, 'preferred_date' => '2027-01-09', ...$attributes]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function confirmation(array $overrides = []): array
{
    return ['date' => '2027-01-09', 'time' => '17:30', 'duration' => '45', 'notify' => 'email', ...$overrides];
}

it('lists the requests waiting for an answer, the upcoming appointments and the closed ones', function (): void {
    ownerAppointment();
    ownerAppointment()->update(['status' => AppointmentStatus::Confirmed, 'starts_at' => '2027-01-05 08:00:00', 'duration_minutes' => 30]);
    ownerAppointment(['status' => AppointmentStatus::Declined]);

    $this->get(route('appointments.index'))
        ->assertOk()
        ->assertSeeInOrder([__('appointments.lists.requests'), 'Asked for Saturday, January 9, 2027 · Morning', __('appointments.lists.upcoming'), 'Confirmed for Tuesday, January 5, 2027, 10:00 AM', __('appointments.lists.past'), 'Declined'])
        ->assertSee('Nile Clinic');
});

it('says where requests come from before the first one arrives', function (): void {
    $this->get(route('appointments.index'))
        ->assertOk()
        ->assertSee(__('appointments.empty.title'));
});

it('shows what the visitor asked for, the note and the ways to reach them', function (): void {
    $appointment = ownerAppointment(['notes' => 'أفضّل الاتصال قبل الموعد.', 'time_preference' => 'specific', 'preferred_time' => '17:30']);

    $this->get(route('appointments.show', $appointment))
        ->assertOk()
        ->assertSee('Saturday, January 9, 2027 · 5:30 PM')
        ->assertSee('أفضّل الاتصال قبل الموعد.')
        ->assertSee('Nile Clinic')
        ->assertSee('href="tel:+201012345678"', false)
        ->assertSee(__('appointments.confirm.title'))
        ->assertSee(__('appointments.propose.title'))
        ->assertSee('value="2027-01-09"', false)
        ->assertSee('value="17:30"', false);
});

it('shows the appointment on its lead page', function (): void {
    $appointment = ownerAppointment();

    $this->get(route('leads.show', $appointment->lead_id))
        ->assertOk()
        ->assertSee(__('appointments.lead_card.title'))
        ->assertSee('Asked for Saturday, January 9, 2027 · Morning')
        ->assertSee(route('appointments.show', $appointment), false)
        ->assertSee(__('crm.form_types.appointment'));
});

it('confirms by email with a calendar file in the visitor language, and notes it on the timeline', function (): void {
    Mail::fake();
    $appointment = ownerAppointment();
    inWorkspaceLocation();

    $this->post(route('appointments.confirmation.store', $appointment), confirmation())
        ->assertRedirect(route('appointments.show', $appointment))
        ->assertSessionHas('status', __('appointments.flash.confirmed_email'));

    $appointment->refresh();

    expect($appointment)
        ->status->toBe(AppointmentStatus::Confirmed)
        ->duration_minutes->toBe(45)
        ->and($appointment->starts_at?->toIso8601String())->toBe('2027-01-09T15:30:00+00:00');

    Mail::assertQueued(AppointmentVisitorMail::class, function (AppointmentVisitorMail $mail) use ($appointment): bool {
        $calendar = str_replace("\r\n ", '', (string) $mail->calendar);

        return $mail->hasTo('mona@example.com')
            && $mail->subjectLine === 'تأكّد موعدك مع Nile Clinic'
            && in_array('مرحبًا منى سالم،', $mail->paragraphs, true)
            && str_contains(implode(' ', $mail->paragraphs), 'السبت، 9 يناير 2027، 17:30')
            && str_contains($calendar, "DTSTART:20270109T153000Z\r\n")
            && str_contains($calendar, "DTEND:20270109T161500Z\r\n")
            && str_contains($calendar, 'UID:'.$appointment->id.'@')
            && str_contains($calendar, 'LOCATION:عيادة المعادي – ١٢ شارع ٩، المعادي، القاهرة')
            && str_contains($calendar, 'SUMMARY:موعد مع Nile Clinic');
    });

    $activity = CrmActivity::query()->where('type', ActivityType::Appointment)->sole();

    expect($activity->lead_id)->toBe($appointment->lead_id)
        ->and($activity->actor_id)->toBe($this->workspace->owner->id)
        ->and($activity->payload)->toEqual([
            'action' => 'confirmed',
            'from' => 'requested',
            'to' => 'confirmed',
            'starts_at' => '2027-01-09T15:30:00+00:00',
            'duration_minutes' => 45,
            'timezone' => 'Africa/Cairo',
            'notified' => 'email',
        ])
        ->and($activity->summary())->toBe($this->workspace->owner->name.' confirmed the appointment for Saturday, January 9, 2027, 5:30 PM (the visitor was emailed)');
});

/**
 * The owner's first location, for the calendar file's place.
 */
function inWorkspaceLocation(): Location
{
    return Location::factory()->create();
}

it('confirms through a pre-filled WhatsApp message in the visitor language', function (string $locale, string $text): void {
    Mail::fake();
    $appointment = ownerAppointment(['locale' => $locale]);

    $this->post(route('appointments.confirmation.store', $appointment), confirmation(['notify' => 'whatsapp']))
        ->assertSessionHas('status', __('appointments.flash.confirmed_whatsapp'));

    $link = (string) session('whatsapp');

    expect($link)->toStartWith('https://wa.me/201012345678?text=')
        ->and(rawurldecode(substr($link, strpos($link, '=') + 1)))->toContain($text);

    Mail::assertNothingQueued();

    $this->get(route('appointments.show', $appointment))
        ->assertSee(__('appointments.show.open_whatsapp'))
        ->assertSee('data-appointment="whatsapp"', false);
})->with([
    'Arabic' => ['ar', 'تأكّد موعدك مع Nile Clinic في السبت، 9 يناير 2027، 17:30.'],
    'English' => ['en', 'Your appointment with Nile Clinic is confirmed for Saturday, January 9, 2027, 5:30 PM.'],
]);

it('proposes another time and keeps the request open', function (): void {
    Mail::fake();
    $appointment = ownerAppointment();

    $this->post(route('appointments.proposal.store', $appointment), ['date' => '2027-01-10', 'time' => '11:00', 'notify' => 'email'])
        ->assertSessionHas('status', __('appointments.flash.proposed_email'));

    expect($appointment->refresh())
        ->status->toBe(AppointmentStatus::Requested)
        ->and($appointment->proposed_at?->toIso8601String())->toBe('2027-01-10T09:00:00+00:00');

    Mail::assertQueued(AppointmentVisitorMail::class, fn (AppointmentVisitorMail $mail): bool => $mail->calendar === null && str_contains(implode(' ', $mail->paragraphs), 'الأحد، 10 يناير 2027، 11:00'));

    expect(CrmActivity::query()->where('type', ActivityType::Appointment)->sole()->summary())
        ->toBe($this->workspace->owner->name.' proposed another time: Sunday, January 10, 2027, 11:00 AM (the visitor was emailed)');
});

it('refuses a time that cannot be set or a way the visitor cannot be reached', function (array $changes, string $error, ?array $contact): void {
    $appointment = ownerAppointment(contact: $contact === null ? null : Contact::factory()->reachableAt(...$contact)->create());

    $this->post(route('appointments.confirmation.store', $appointment), confirmation($changes))
        ->assertSessionHasErrors([$error]);

    expect($appointment->refresh()->status)->toBe(AppointmentStatus::Requested);
})->with([
    'a time already past' => [['date' => '2027-01-04', 'time' => '08:00'], 'time', null],
    'no date' => [['date' => ''], 'date', null],
    'an odd length' => [['duration' => '7'], 'duration', null],
    'email without an address' => [['notify' => 'email'], 'notify', [null, '+201012345678']],
    'WhatsApp without a number' => [['notify' => 'whatsapp'], 'notify', ['mona@example.com', null]],
]);

it('moves an appointment only along its statuses, noting each change', function (AppointmentStatus $from, AppointmentStatus $to, bool $allowed): void {
    $appointment = ownerAppointment(['status' => $from]);

    $response = $this->put(route('appointments.status.update', $appointment), ['status' => $to->value]);

    if ($allowed) {
        $response->assertSessionHasNoErrors();
        expect($appointment->refresh()->status)->toBe($to)
            ->and(CrmActivity::query()->where('type', ActivityType::Appointment)->sole()->payload)->toEqual(['action' => 'status', 'from' => $from->value, 'to' => $to->value]);
    } else {
        $response->assertSessionHasErrors(['status']);
        expect($appointment->refresh()->status)->toBe($from);
    }
})->with([
    'decline a request' => [AppointmentStatus::Requested, AppointmentStatus::Declined, true],
    'complete a confirmed one' => [AppointmentStatus::Confirmed, AppointmentStatus::Completed, true],
    'a no-show' => [AppointmentStatus::Confirmed, AppointmentStatus::NoShow, true],
    'cancel a confirmed one' => [AppointmentStatus::Confirmed, AppointmentStatus::Cancelled, true],
    'complete a request' => [AppointmentStatus::Requested, AppointmentStatus::Completed, false],
    'reopen a declined one' => [AppointmentStatus::Declined, AppointmentStatus::Cancelled, false],
]);

it('no longer takes a time once the appointment is closed', function (): void {
    $appointment = ownerAppointment(['status' => AppointmentStatus::Completed]);

    $this->post(route('appointments.confirmation.store', $appointment), confirmation())->assertSessionHasErrors(['date']);
    $this->post(route('appointments.proposal.store', $appointment), confirmation())->assertSessionHasErrors(['date'], errorBag: 'propose');
});

it('counts the requests waiting for an answer in the navigation', function (): void {
    ownerAppointment();
    ownerAppointment();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('appointments.waiting_count', ['count' => 2]));
});

it('keeps appointments inside their workspace', function (): void {
    workspaceIsolation(fn (): Appointment => ownerAppointment(['notes' => 'Isolated note']))
        ->list(route('appointments.index'), fn (Appointment $appointment): string => 'منى سالم')
        ->view(fn (Appointment $appointment): string => route('appointments.show', $appointment))
        ->update(fn (Appointment $appointment): string => route('appointments.confirmation.store', $appointment), confirmation(['notify' => 'none']), 'POST')
        ->update(fn (Appointment $appointment): string => route('appointments.proposal.store', $appointment), confirmation(['notify' => 'none']), 'POST')
        ->update(fn (Appointment $appointment): string => route('appointments.status.update', $appointment), ['status' => 'declined'])
        ->assert();
});
