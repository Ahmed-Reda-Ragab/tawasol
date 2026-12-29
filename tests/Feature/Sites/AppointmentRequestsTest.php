<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Events\AppointmentRequested;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Profile\Models\Location;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UpdateAppointmentSettings;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Themes\Themes;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

/*
 * Appointment requests on a website (P3-16, S13-03 and S13-04): the per-website setting, the
 * "Book appointment" header button and section that exist only while it is on, the request
 * form on the form framework with closed days refused, and the lead with origin appointment
 * and its appointments row.
 */

beforeEach(function (): void {
    Carbon::setTestNow('2027-01-04 09:00:00');
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->endpoint = route('sites.forms.store', ['site' => 'clinic']);

    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inAppointmentWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the preset (Freelancer unless another is given) at clinic.{sites.domain} in
 * Arabic and English, with a profile, one service and a location open Saturday to Thursday
 * (closed on Friday), its appointments turned on unless $enabled is false, published unless
 * $publish is false. $arrange runs on the draft.
 *
 * @param  (Closure(Website): mixed)|null  $arrange
 */
function appointmentWebsite(bool $enabled = true, bool $sensitive = false, bool $publish = true, ?Closure $arrange = null, string $preset = 'freelancer'): Website
{
    return inAppointmentWorkspace(function () use ($enabled, $sensitive, $publish, $arrange, $preset): Website {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
        Service::factory()->create(['name' => ['ar' => 'كشف عام', 'en' => 'General check-up']]);
        Location::factory()->openOn(['sat', 'sun', 'mon', 'tue', 'wed', 'thu'])->create();

        $website = app(CreateWebsite::class)->handle('Clinic', app(PresetRegistry::class)->find($preset), SiteLanguages::ArabicAndEnglish->locales());
        $website->update(['slug' => 'clinic']);

        if ($enabled) {
            app(UpdateAppointmentSettings::class)->handle($website, new AppointmentSettings(true, $sensitive));
        }

        if ($arrange !== null) {
            $arrange($website->refresh());
        }

        if ($publish) {
            app(PublishWebsite::class)->handle($website->refresh(), test()->workspace->owner);
        }

        return $website->refresh();
    });
}

function appointmentSectionOf(Website $website): PageSection
{
    return PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', 'appointment')->sole();
}

/**
 * A valid request for next Saturday (2027-01-09) at a specific time, with a note.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function appointmentAnswers(Website $website, array $overrides = []): array
{
    $section = appointmentSectionOf($website);

    return [
        FormSchema::SECTION_INPUT => $section->id,
        FormSchema::LOCALE_INPUT => 'ar',
        FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue($website->id, $section->id, now()->getTimestamp() - 10),
        FormSchema::HONEYPOT_INPUT => '',
        'service' => (string) Service::withoutWorkspaceScope()->value('id'),
        'preferred_day' => '2027-01-09',
        'time_preference' => 'specific',
        'preferred_time' => '17:30',
        'name' => 'منى سالم',
        'phone' => '01012345678',
        'email' => 'mona@example.com',
        'notes' => 'أفضّل الاتصال قبل الموعد.',
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $data
 */
function sendAppointment(array $data): TestResponse
{
    return test()->withHeader('Accept', 'application/json')->post(test()->endpoint, $data);
}

/**
 * The published home page in Arabic (the address root) or English.
 */
function appointmentPage(string $locale = 'ar'): string
{
    $parameters = $locale === 'ar' ? ['site' => 'clinic'] : ['site' => 'clinic', 'locale' => $locale];

    return (string) test()->get(route('sites.page', $parameters))->assertOk()->getContent();
}

describe('the website setting', function (): void {
    beforeEach(function (): void {
        $this->actingAs($this->workspace->owner);
    });

    it('adds the Book Appointment section before the contact form and points the header at it', function (): void {
        $website = appointmentWebsite(enabled: false, publish: false);

        $this->put(route('websites.appointments.update', $website), ['enabled' => '1'])
            ->assertRedirect(route('websites.show', $website))
            ->assertSessionHas('status', __('websites.status_messages.appointments_added'));

        $website->refresh();
        $types = PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->orderBy('sort_order')->pluck('type')->all();

        expect(AppointmentSettings::fromSettings($website->settings))->toEqual(new AppointmentSettings(true, false))
            ->and(HeaderAction::fromSettings($website->settings))->toBe(HeaderAction::BookAppointment)
            ->and($types)->toBe(['hero', 'about', 'services', 'appointment', 'contact', 'social']);

        $this->put(route('websites.appointments.update', $website), ['enabled' => '1', 'sensitive' => '1'])
            ->assertSessionHas('status', __('websites.status_messages.appointments_saved'));

        expect(AppointmentSettings::fromSettings($website->refresh()->settings)->sensitive)->toBeTrue()
            ->and(PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', 'appointment')->count())->toBe(1);
    });

    it('falls back to the contact form in the header once appointments are off', function (): void {
        $website = appointmentWebsite(publish: false);

        $this->put(route('websites.appointments.update', $website), [])
            ->assertSessionHas('status', __('websites.status_messages.appointments_off'));

        $website->refresh();

        expect(AppointmentSettings::fromSettings($website->settings)->enabled)->toBeFalse()
            ->and($website->settings[HeaderAction::SETTING])->toBe('book_appointment')
            ->and(HeaderAction::fromSettings($website->settings))->toBe(HeaderAction::Contact);

        $this->get(route('websites.show', $website))
            ->assertOk()
            ->assertDontSee('value="book_appointment"', false);
    });

    it('offers the section and the header choice only while appointments are on', function (bool $enabled): void {
        $website = appointmentWebsite(enabled: $enabled, publish: false);

        $page = $this->get(route('websites.show', $website))->assertOk();
        $enabled ? $page->assertSee('value="book_appointment"', false) : $page->assertDontSee('value="book_appointment"', false);

        $chosen = $this->put(route('websites.header-action.update', $website), ['header_action' => 'book_appointment']);
        $enabled ? $chosen->assertSessionHasNoErrors() : $chosen->assertSessionHasErrors(['header_action']);

        $this->withHeader('Accept', 'application/json')
            ->post(route('websites.sections.store', $website), ['type' => 'appointment', 'variant' => 'card'])
            ->assertStatus($enabled ? 201 : 422);
    })->with(['on' => [true], 'off' => [false]]);

    it('keeps the appointment settings inside their workspace', function (): void {
        workspaceIsolation(fn (): Website => Website::factory()->create())
            ->update(fn (Website $website): string => route('websites.appointments.update', $website), ['enabled' => '1'])
            ->assert();
    });
});

describe('a request from the website', function (): void {
    it('makes a lead with origin appointment and an appointment that keeps the note encrypted', function (): void {
        Event::fake([AppointmentRequested::class]);
        $website = appointmentWebsite();

        sendAppointment(appointmentAnswers($website))
            ->assertOk()
            ->assertJson(['ok' => true, 'message' => __('sections.defaults.appointment.success_message', [], 'ar')]);

        $lead = Lead::withoutWorkspaceScope()->sole();
        $appointment = Appointment::withoutWorkspaceScope()->sole();

        expect($lead)
            ->origin->toBe(LeadOrigin::Appointment)
            ->form_type->toBe(FormType::Appointment)
            ->message->toBeNull()
            ->and($appointment)
            ->workspace_id->toBe($this->workspace->id)
            ->lead_id->toBe($lead->id)
            ->contact_id->toBe($lead->contact_id)
            ->website_id->toBe($website->id)
            ->service_id->toBe($lead->service_id)
            ->status->toBe(AppointmentStatus::Requested)
            ->time_preference->toBe('specific')
            ->preferred_time->toBe('17:30')
            ->notes->toBe('أفضّل الاتصال قبل الموعد.')
            ->sensitive->toBeFalse()
            ->locale->toBe('ar')
            ->timezone->toBe('Africa/Cairo')
            ->and($appointment->preferred_date->toDateString())->toBe('2027-01-09')
            ->and((string) DB::table('appointments')->value('notes'))->not->toContain('أفضّل')
            ->and(array_column(FormSubmission::withoutWorkspaceScope()->sole()->answers, 'key'))->toContain('preferred_day', 'time_preference', 'preferred_time');

        Event::assertDispatched(AppointmentRequested::class, fn (AppointmentRequested $event): bool => $event->appointmentId === $appointment->id && $event->leadId === $lead->id);
    });

    it('marks the appointment of a website that handles health information', function (): void {
        $website = appointmentWebsite(sensitive: true);

        sendAppointment(appointmentAnswers($website))->assertOk();

        expect(Appointment::withoutWorkspaceScope()->sole()->sensitive)->toBeTrue();
    });

    it('keeps a Doctor website request private: Telegram gets only the name and the requested time', function (): void {
        config(['services.telegram.bot_token' => '123456:TEST-BOT-TOKEN', 'services.telegram.bot_username' => 'TawasolTestBot']);
        Http::preventStrayRequests();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 42]])]);
        Mail::fake();
        $this->workspace->owner->forceFill(['locale' => 'en'])->save();
        inAppointmentWorkspace(fn (): NotificationChannel => NotificationChannel::factory()->for($this->workspace->owner, 'user')->telegram('777000111')
            ->create(['settings' => ['hide_contact_details' => false, 'chat_name' => 'Clinic']]));
        $website = appointmentWebsite(enabled: false, preset: 'doctor');

        sendAppointment(appointmentAnswers($website))->assertOk();

        expect(Appointment::withoutWorkspaceScope()->sole()->sensitive)->toBeTrue()
            ->and((string) DB::table('appointments')->value('notes'))->not->toContain('أفضّل');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains($request['text'], 'منى سالم')
            && str_contains($request['text'], 'Saturday, January 9, 2027 · 5:30 PM')
            && ! str_contains($request['text'], '01012345678')
            && ! str_contains($request['text'], 'mona@example.com')
            && ! str_contains($request['text'], 'أفضّل')
            && ! str_contains($request['text'], 'كشف عام')
            && ! str_contains($request['text'], 'Clinic'));
    });

    it('refuses a day the owner is closed, naming it in the visitor language', function (string $language, string $day): void {
        $website = appointmentWebsite();

        sendAppointment(appointmentAnswers($website, ['preferred_day' => '2027-01-08', FormSchema::LOCALE_INPUT => $language]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.preferred_day.0', __('forms.errors.closed_day', ['day' => $day], $language));

        expect(FormSubmission::withoutWorkspaceScope()->count())->toBe(0)
            ->and(Appointment::withoutWorkspaceScope()->count())->toBe(0);
    })->with([
        'Arabic' => ['ar', 'الجمعة'],
        'English' => ['en', 'Friday'],
    ]);

    it('takes any day while no location publishes working hours', function (): void {
        $website = appointmentWebsite(arrange: fn (): int => Location::query()->update(['hours' => null]));

        sendAppointment(appointmentAnswers($website, ['preferred_day' => '2027-01-08']))->assertOk();
    });

    it('asks for the day and the phone, never for the email', function (array $changes, ?string $error): void {
        $website = appointmentWebsite();
        $response = sendAppointment(appointmentAnswers($website, $changes));

        $error === null ? $response->assertOk() : $response->assertUnprocessable()->assertJsonValidationErrors([$error]);
    })->with([
        'no email' => [['email' => ''], null],
        'no note' => [['notes' => ''], null],
        'a part of the day' => [['time_preference' => 'evening', 'preferred_time' => ''], null],
        'no phone' => [['phone' => ''], 'phone'],
        'a phone nobody can call' => [['phone' => '000 000'], 'phone'],
        'no day' => [['preferred_day' => ''], 'preferred_day'],
        'a day in the past' => [['preferred_day' => '2027-01-02'], 'preferred_day'],
        'a specific time without the time' => [['preferred_time' => ''], 'preferred_time'],
        'a time that is not one' => [['preferred_time' => '25:00'], 'preferred_time'],
    ]);

    it('says when the phone cannot be called', function (): void {
        $website = appointmentWebsite();

        sendAppointment(appointmentAnswers($website, ['phone' => '000 000']))
            ->assertJsonPath('errors.phone.0', __('forms.errors.phone_invalid', [], 'ar'));
    });

    it('refuses requests once appointments are off, even before the next publish', function (): void {
        $website = appointmentWebsite();
        inAppointmentWorkspace(fn (): bool => app(UpdateAppointmentSettings::class)->handle($website, new AppointmentSettings(false)));

        sendAppointment(appointmentAnswers($website))
            ->assertUnprocessable()
            ->assertJsonPath('errors.'.FormSchema::FORM_ERROR.'.0', __('forms.errors.appointments_off', [], 'ar'));

        expect(FormSubmission::withoutWorkspaceScope()->count())->toBe(0);
    });
});

describe('the public website', function (): void {
    it('shows the Book Appointment section and header button while appointments are on', function (string $language, string $button, string $openDays): void {
        appointmentWebsite();

        $page = appointmentPage($language);

        expect($page)
            ->toContain('<section id="appointment"', 'href="#appointment" data-header-action="book_appointment"', $button)
            ->toContain('name="preferred_day"', 'data-open-days="1,2,3,4,6,7"', 'type="time"', 'data-depends-on="time_preference"')
            ->toContain($openDays);
    })->with([
        'Arabic' => ['ar', 'احجز موعدك', 'نستقبل المواعيد أيام السبت، الأحد، الاثنين، الثلاثاء، الأربعاء، الخميس.'],
        'English' => ['en', 'Book appointment', 'We take appointments on Saturday, Sunday, Monday, Tuesday, Wednesday, Thursday.'],
    ]);

    it('leaves the section and the button out while appointments are off', function (): void {
        appointmentWebsite(arrange: fn (Website $website): bool => app(UpdateAppointmentSettings::class)->handle($website, new AppointmentSettings(false)));

        expect(appointmentPage('en'))
            ->not->toContain('<section id="appointment"', 'data-header-action="book_appointment"')
            ->toContain('data-header-action="contact"');
    });

    it('stops showing the form when appointments are turned off after publishing', function (): void {
        config(['sites.cache.ttl' => 0]);
        $website = appointmentWebsite();
        inAppointmentWorkspace(fn (): bool => app(UpdateAppointmentSettings::class)->handle($website, new AppointmentSettings(false)));

        expect(appointmentPage('en'))->not->toContain('<section id="appointment"');
    });
});

dataset('appointment themes', fn (): array => collect(Themes::all())
    ->mapWithKeys(fn (Theme $theme): array => [$theme->key => [$theme->key]])
    ->put('shared views', ['without-views'])
    ->all());

/**
 * Renders the Book Appointment section from its defaults while the dashboard is in the other language.
 */
function renderAppointmentSection(string $theme, string $variant, Locale $locale, bool $appointments = true, bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $type = app(SectionRegistry::class)->find('appointment');
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'appointment',
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => (array) $type?->defaults($locale, 'freelancer')],
        'binding' => null,
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render($theme, $section, new SiteContext($locale, null, $preview, appointments: $appointments))?->toHtml();
}

it('draws the request form in every layout and theme, in both languages', function (string $variant, Locale $locale, array $words, string $theme): void {
    $this->workspace = enterWorkspace();
    Location::factory()->openOn(['sat', 'sun', 'mon', 'tue', 'wed', 'thu'])->create();

    expect(renderAppointmentSection($theme, $variant, $locale))
        ->toMatch('/^\s*<section id="appointment" data-tone="default" data-section-id="01JTESTSECTION0000000000000"/')
        ->toContain('data-site-form="appointment"', 'type="date"', 'data-open-days="1,2,3,4,6,7"', 'name="time_preference"', 'type="time"', 'name="notes"', 'type="tel"')
        ->toContain(...$words);
})->with(['form' => ['form'], 'card' => ['card']])->with([
    'Arabic' => [Locale::Arabic, ['احجز موعدك', 'يوم الموعد', 'ساعة محددة', 'نستقبل المواعيد أيام', 'أي معلومة تودّ أن نعرفها قبل موعدك.', 'نعتذر، لا نعمل في هذا اليوم. يُرجى اختيار يوم آخر.']],
    'English' => [Locale::English, ['Book an appointment', 'Day of the appointment', 'A specific time', 'We take appointments on', 'Anything we should know before your appointment.', 'We are closed on this day. Please choose another day.']],
])->with('appointment themes');

it('is left out of a public page while appointments are off, and says how to turn them on in the preview', function (string $variant): void {
    $this->workspace = enterWorkspace();

    expect(renderAppointmentSection('without-views', $variant, Locale::English, appointments: false))->toBe('')
        ->and(renderAppointmentSection('without-views', $variant, Locale::English, appointments: false, preview: true))
        ->toContain(__('site.preview.appointments_off', [], 'en'), 'data-site-form="appointment"')
        ->and(renderAppointmentSection('without-views', $variant, Locale::English, appointments: true, preview: true))
        ->not->toContain(__('site.preview.appointments_off', [], 'en'));
})->with(['form', 'card']);
