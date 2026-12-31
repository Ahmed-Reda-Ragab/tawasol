<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeResult;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Privacy\IpHash;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

/*
 * The public form endpoint (P1-11, tasks S7-11 and S7-12): POST {slug}.{sites.domain}/forms
 * validates against the published snapshot's form schema, filters spam, hands the request
 * to the CRM intake and thanks the visitor in the page's language.
 */

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->endpoint = route('sites.forms.store', ['site' => 'sara']);
    $this->home = route('sites.page', ['site' => 'sara']);

    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
});

/**
 * Runs the callback inside the test's workspace, or the given one.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function intakeInWorkspace(Closure $callback, ?Workspace $workspace = null): mixed
{
    return app(CurrentWorkspace::class)->runAs(($workspace ?? test()->workspace)->toContext(), $callback);
}

/**
 * A website from the Freelancer preset (hero, about, services, contact) at the address $slug,
 * with a profile and one service, plus a call-back, a service request and a consultation
 * section, published unless $publish is false. $arrange runs on the draft first.
 *
 * @param  (Closure(Website): mixed)|null  $arrange
 */
function intakeWebsite(string $languages = 'ar_en', ?Closure $arrange = null, bool $publish = true, string $slug = 'sara', ?Workspace $workspace = null): Website
{
    $workspace ??= test()->workspace;

    return intakeInWorkspace(function () use ($languages, $arrange, $publish, $slug, $workspace): Website {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from($languages)->locales());
        $website->update(['slug' => $slug]);

        foreach (['callback' => 'card', 'service_request' => 'form', 'consultation' => 'form'] as $type => $variant) {
            app(AddSection::class)->handle($website, app(SectionRegistry::class)->find($type), $variant);
        }

        if ($arrange !== null) {
            $arrange($website);
        }

        if ($publish) {
            app(PublishWebsite::class)->handle($website, $workspace->owner);
        }

        return $website;
    }, $workspace);
}

function intakeSection(Website $website, string $type): PageSection
{
    return PageSection::withoutWorkspaceScope()->where('website_id', $website->id)->where('type', $type)->sole();
}

/**
 * Changes a section's draft content in every language.
 *
 * @param  array<string, mixed>  $changes
 */
function intakeEditSection(Website $website, string $type, array $changes): void
{
    $section = intakeSection($website, $type);
    $content = $section->content;

    foreach (array_keys($content) as $code) {
        $content[$code] = [...$content[$code], ...$changes];
    }

    $section->forceFill(['content' => $content])->save();
}

/**
 * A token for the section, issued $age seconds ago.
 */
function intakeToken(Website $website, PageSection $section, int $age = 10): string
{
    return app(FormTokens::class)->issue($website->id, $section->id, now()->getTimestamp() - $age);
}

/**
 * Valid answers for each form type's starting fields.
 *
 * @return array<string, string>
 */
function intakeAnswers(string $type): array
{
    $service = (string) Service::withoutWorkspaceScope()->value('id');

    return match ($type) {
        'contact' => ['name' => 'سارة أحمد', 'email' => 'sara@example.com', 'phone' => '01012345678', 'message' => 'أرغب في الاستفسار.'],
        'callback' => ['name' => 'سارة أحمد', 'phone' => '01012345678', 'time_window' => 'evening'],
        'service_request' => ['service' => $service, 'message' => 'شعار لمقهى جديد.', 'timeline' => 'month', 'name' => 'سارة أحمد', 'phone' => '01012345678', 'email' => 'sara@example.com'],
        'consultation' => ['service' => $service, 'preferred_contact' => 'whatsapp', 'message' => 'استشارة عن هوية المتجر.', 'name' => 'سارة أحمد', 'phone' => '01012345678'],
        default => [],
    };
}

/**
 * The fields a form posts besides the answers.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function intakeEnvelope(Website $website, PageSection $section, array $overrides = []): array
{
    return [
        FormSchema::SECTION_INPUT => $section->id,
        FormSchema::LOCALE_INPUT => 'ar',
        FormSchema::TOKEN_INPUT => intakeToken($website, $section),
        FormSchema::HONEYPOT_INPUT => '',
        ...$overrides,
    ];
}

/**
 * Sends a form as the page's script does (Accept: application/json).
 *
 * @param  array<string, mixed>  $data
 */
function intakeSend(array $data): TestResponse
{
    return test()->withHeader('Accept', 'application/json')->post(test()->endpoint, $data);
}

/**
 * The token of the section's form in a page.
 */
function intakeTokenIn(string $html, PageSection $section): ?string
{
    $form = (string) strstr($html, 'id="form-'.$section->id.'"');

    return preg_match('/name="form_token" value="([^"]+)"/', $form, $matches) === 1 ? $matches[1] : null;
}

it('makes a lead of the form\'s type from every form section, and thanks the visitor in the page language', function (string $type, string $language): void {
    $website = intakeWebsite();
    $section = intakeSection($website, $type);

    intakeSend([...intakeEnvelope($website, $section, [FormSchema::LOCALE_INPUT => $language]), ...intakeAnswers($type)])
        ->assertOk()
        ->assertExactJson([
            'ok' => true,
            'message' => __('sections.defaults.'.$type.'.success_message', [], $language),
            'whatsapp' => null,
        ]);

    $submission = FormSubmission::withoutWorkspaceScope()->sole();
    $lead = Lead::withoutWorkspaceScope()->sole();

    expect($submission)
        ->workspace_id->toBe($this->workspace->id)
        ->website_id->toBe($website->id)
        ->section_id->toBe($section->id)
        ->page_id->toBe($section->page_id)
        ->locale->toBe($language)
        ->spam_verdict->toBe(SpamVerdict::Clean)
        ->and($submission->form_type->value)->toBe($type)
        ->and($lead->form_type?->value)->toBe($type)
        ->and($lead->submission_id)->toBe($submission->id)
        ->and(array_column($submission->answers, 'key'))->toContain('name', 'phone');
})->with(['contact', 'callback', 'service_request', 'consultation'])->with(['ar', 'en']);

it('keeps the answers with their labels in the visitor\'s language, the service, the UTM and a hashed IP', function (): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'service_request');
    $service = intakeInWorkspace(fn (): Service => Service::query()->sole());

    $this->withHeader('Accept', 'application/json')
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->post($this->endpoint, [
            ...intakeEnvelope($website, $section, [FormSchema::LOCALE_INPUT => 'en']),
            ...intakeAnswers('service_request'),
            'utm_source' => 'instagram',
            'utm_campaign' => 'spring',
            'referrer' => 'https://www.google.com/search?q=logo',
        ])
        ->assertOk();

    $submission = FormSubmission::withoutWorkspaceScope()->sole();

    expect($submission)
        ->service_id->toBe($service->id)
        ->utm_source->toBe('instagram')
        ->utm_campaign->toBe('spring')
        ->referrer->toBe('https://www.google.com/search')
        ->ip_hash->toBe(IpHash::of('203.0.113.9'))
        ->and($submission->answers[0])->toEqual(['key' => 'service', 'label' => 'Service', 'value' => 'Logo design', 'type' => 'choice'])
        ->and(collect($submission->answers)->firstWhere('key', 'timeline')['value'])->toBe('Within a month');
});

it('tells the CRM which link brought the visitor', function (array $input, string $referer, string $source): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    test()->withHeader('Referer', $this->home.$referer);
    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback'), ...$input])->assertOk();

    expect(Lead::withoutWorkspaceScope()->sole()->source->value)->toBe($source);
})->with([
    'the marker the script sends' => [['src' => 'qr'], '', 'qr'],
    'the marker in the page address, without JavaScript' => [[], '?src=directory', 'directory'],
    'a shared link' => [['src' => 'link'], '', 'direct'],
    'no marker' => [[], '', 'website'],
    'a marker nobody made' => [['src' => 'manual'], '', 'website'],
    'a malformed marker' => [['src' => ['qr']], '', 'website'],
]);

it('keeps the answer to a custom question under its label', function (): void {
    $website = intakeWebsite(arrange: fn (Website $website) => intakeEditSection($website, 'callback', [
        'questions' => [['id' => 'q1', 'label' => 'How did you hear of me?', 'type' => 'short_text', 'required' => true, 'options' => '']],
    ]));
    $section = intakeSection($website, 'callback');

    intakeSend([...intakeEnvelope($website, $section, [FormSchema::LOCALE_INPUT => 'en']), ...intakeAnswers('callback')])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['q_q1']);

    intakeSend([...intakeEnvelope($website, $section, [FormSchema::LOCALE_INPUT => 'en']), ...intakeAnswers('callback'), 'q_q1' => 'From a friend'])->assertOk();

    expect(collect(FormSubmission::withoutWorkspaceScope()->sole()->answers)->firstWhere('key', 'q_q1'))
        ->toEqual(['key' => 'q_q1', 'label' => 'How did you hear of me?', 'value' => 'From a friend', 'type' => 'short_text']);
});

it('ignores an input the form does not have, and never asks for one the owner hid', function (): void {
    $website = intakeWebsite(arrange: function (Website $website): void {
        $fields = intakeSection($website, 'contact')->contentFor('ar')['fields'];
        intakeEditSection($website, 'contact', ['fields' => [...$fields, 'message' => ['shown' => false, 'required' => true]]]);
    });
    $section = intakeSection($website, 'contact');
    $answers = intakeAnswers('contact');
    unset($answers['message']);

    intakeSend([...intakeEnvelope($website, $section), ...$answers, 'is_admin' => '1', 'q_forged' => 'Injected', 'message' => 'Hidden'])->assertOk();

    expect(array_column(FormSubmission::withoutWorkspaceScope()->sole()->answers, 'key'))->toBe(['name', 'email', 'phone'])
        ->and(Lead::withoutWorkspaceScope()->sole()->message)->toBeNull();
});

it('answers 422 with each error under its input, in the visitor\'s language', function (string $language, string $name): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    $response = intakeSend([...intakeEnvelope($website, $section, [FormSchema::LOCALE_INPUT => $language]), 'name' => '', 'phone' => 'abc'])
        ->assertUnprocessable()
        ->assertJsonPath('ok', false)
        ->assertJsonValidationErrors(['name', 'phone']);

    expect($response->json('errors.name.0'))->toContain($name)
        ->and(app(FormTokens::class)->check($response->json('token'), $website->id, $section->id)->value)->toBe('valid')
        ->and(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'Arabic' => ['ar', 'الاسم'],
    'English' => ['en', 'The Name field'],
]);

it('sends a visitor without JavaScript back to the form with the thank-you message', function (): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    $response = $this->post($this->endpoint, [...intakeEnvelope($website, $section), ...intakeAnswers('callback')])
        ->assertStatus(303)
        ->assertHeaderMissing('Set-Cookie');
    $location = (string) $response->headers->get('Location');

    expect($location)->toStartWith($this->home.'?form_result=')->toEndWith('#callback');

    $this->get($location)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeaderMissing('Set-Cookie')
        ->assertSee('role="status"', false)
        ->assertSee(__('sections.defaults.callback.success_message', [], 'ar'))
        ->assertDontSee('id="form-'.$section->id.'"', false)
        ->assertSee('id="form-'.intakeSection($website, 'contact')->id.'"', false);

    $this->get($location)->assertOk()->assertSee('id="form-'.$section->id.'"', false);
    expect(Lead::withoutWorkspaceScope()->count())->toBe(1);
});

it('sends a visitor without JavaScript back with the errors and their answers', function (): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    $location = (string) $this->post($this->endpoint, [...intakeEnvelope($website, $section, [FormSchema::LOCALE_INPUT => 'en']), 'name' => 'Sara', 'phone' => 'abc'])
        ->assertStatus(303)
        ->headers->get('Location');

    expect($location)->toStartWith(route('sites.page', ['site' => 'sara', 'locale' => 'en']).'?form_result=');

    $html = (string) $this->get($location)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->getContent();

    expect($html)->toContain('id="form-'.$section->id.'-phone-error"', 'value="Sara"', 'value="abc"')
        ->and(app(FormTokens::class)->check(intakeTokenIn($html, $section), $website->id, $section->id)->value)->toBe('valid')
        ->and(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('keeps a form with the honeypot filled, or sent too fast, as spam without a lead, and thanks it like any other', function (Closure $spam): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    intakeSend([...intakeEnvelope($website, $section, $spam($website, $section)), ...intakeAnswers('callback')])
        ->assertOk()
        ->assertJson(['ok' => true, 'message' => __('sections.defaults.callback.success_message', [], 'ar')]);

    expect(FormSubmission::withoutWorkspaceScope()->sole()->spam_verdict)->toBe(SpamVerdict::Spam)
        ->and(Lead::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'honeypot' => [fn (): array => [FormSchema::HONEYPOT_INPUT => 'https://spam.example']],
    'too fast' => [fn (Website $website, PageSection $section): array => [FormSchema::TOKEN_INPUT => intakeToken($website, $section, 1)]],
]);

it('keeps why a form was held, so the spam folder lists the fast ones but not the bots', function (Closure $spam, SpamReason $reason): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    intakeSend([...intakeEnvelope($website, $section, $spam($website, $section)), ...intakeAnswers('callback')])->assertOk();

    expect(FormSubmission::withoutWorkspaceScope()->sole()->spam_reason)->toBe($reason);
})->with([
    'honeypot' => [fn (): array => [FormSchema::HONEYPOT_INPUT => 'https://spam.example'], SpamReason::Honeypot],
    'too fast' => [fn (Website $website, PageSection $section): array => [FormSchema::TOKEN_INPUT => intakeToken($website, $section, 1)], SpamReason::TooFast],
]);

it('asks to send again when the token is missing, tampered with, for another form or expired', function (Closure $token): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    $response = intakeSend([...intakeEnvelope($website, $section, [FormSchema::TOKEN_INPUT => $token($website, $section)]), ...intakeAnswers('callback')])
        ->assertUnprocessable()
        ->assertJsonPath('errors.form.0', __('forms.errors.expired', [], 'ar'));

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();

    intakeSend([...intakeEnvelope($website, $section, [FormSchema::TOKEN_INPUT => $response->json('token')]), ...intakeAnswers('callback')])->assertOk();
})->with([
    'missing' => [fn (): string => ''],
    'with another signature' => [fn (Website $website, PageSection $section): string => explode('.', intakeToken($website, $section))[0].'.'.str_repeat('a', 64)],
    'with another issue time' => [fn (Website $website, PageSection $section): string => (now()->getTimestamp() - 60).'.'.explode('.', intakeToken($website, $section))[1]],
    'for another section' => [fn (Website $website): string => intakeToken($website, intakeSection($website, 'contact'))],
    'expired' => [fn (Website $website, PageSection $section): string => intakeToken($website, $section, 90000)],
]);

it('asks to send again when the language is not one of the website\'s', function (): void {
    $website = intakeWebsite('ar');
    $section = intakeSection($website, 'callback');

    intakeSend([...intakeEnvelope($website, $section, [FormSchema::LOCALE_INPUT => 'en']), ...intakeAnswers('callback')])
        ->assertUnprocessable()
        ->assertJsonPath('errors.form.0', __('forms.errors.expired', [], 'ar'));

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('limits the forms a visitor and a website can receive', function (): void {
    config(['sites.forms.limits.visitor_per_minute' => 2, 'sites.forms.limits.website_per_hour' => 3]);
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');
    $send = fn (string $ip, bool $json = true): TestResponse => $this->withHeader('Accept', $json ? 'application/json' : 'text/html')
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post($this->endpoint, [...intakeEnvelope($website, $section), ...intakeAnswers('callback')]);

    $send('203.0.113.1')->assertOk();
    $send('203.0.113.1')->assertOk();
    $send('203.0.113.1')->assertTooManyRequests()->assertJson(['ok' => false, 'message' => __('site.status.too_many.message', [], 'ar')]);
    $send('203.0.113.2')->assertOk();
    $send('203.0.113.3', json: false)->assertTooManyRequests()->assertSee(__('site.status.too_many.title', [], 'ar'));

    expect(FormSubmission::withoutWorkspaceScope()->count())->toBe(3);
});

it('refuses a request bigger than the size limit with 413', function (): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'contact');
    $data = [...intakeEnvelope($website, $section), ...intakeAnswers('contact'), 'message' => str_repeat('a', 40000)];

    $this->postJson($this->endpoint, $data)->assertStatus(413)->assertJsonPath('ok', false);
    $this->post($this->endpoint, $data)->assertStatus(413)->assertSee(__('site.status.too_large.title', [], 'ar'));

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('takes forms without a challenge while Turnstile is not configured', function (): void {
    Http::fake();
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    $this->get($this->home)->assertOk()->assertDontSee('cf-turnstile', false)->assertDontSee('challenges.cloudflare.com', false);
    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertOk();

    Http::assertNothingSent();
    expect(FormSubmission::withoutWorkspaceScope()->sole()->spam_verdict)->toBe(SpamVerdict::Clean);
});

it('checks the Turnstile answer once it is configured', function (Closure $cloudflare, int $status, ?SpamVerdict $verdict): void {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret' => 'secret-key']);
    Http::fake(['challenges.cloudflare.com/*' => $cloudflare]);
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    $page = $this->get($this->home)->assertOk()->assertSee('data-sitekey="site-key"', false);
    expect($page->headers->get('Content-Security-Policy'))->toContain("script-src 'self' https://challenges.cloudflare.com", 'frame-src https://challenges.cloudflare.com');

    $response = $this->withHeader('Accept', 'application/json')
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
        ->post($this->endpoint, [...intakeEnvelope($website, $section), ...intakeAnswers('callback'), 'cf-turnstile-response' => 'answer'])
        ->assertStatus($status);

    Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
        && $request['secret'] === 'secret-key' && $request['response'] === 'answer' && $request['remoteip'] === '203.0.113.5');

    if ($verdict === null) {
        $response->assertJsonPath('errors.form.0', __('forms.errors.challenge', [], 'ar'));
        expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
    } else {
        expect(FormSubmission::withoutWorkspaceScope()->sole()->spam_verdict)->toBe($verdict)
            ->and(Lead::withoutWorkspaceScope()->count())->toBe(1);
    }
})->with([
    'passed' => [fn () => Http::response(['success' => true]), 200, SpamVerdict::Clean],
    'failed' => [fn () => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]), 422, null],
    'Cloudflare down' => [fn () => Http::response('', 502), 200, SpamVerdict::Suspect],
]);

it('refuses a form without a Turnstile answer once it is configured, without asking Cloudflare', function (): void {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret' => 'secret-key']);
    Http::fake();
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertUnprocessable();

    Http::assertNothingSent();
});

it('keeps the submission and the lead when something after them fails', function (): void {
    Exceptions::fake();
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');
    Event::listen(LeadCreated::class, static fn (): never => throw new RuntimeException('The mail server is down.'));

    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertOk()->assertJsonPath('ok', true);

    expect(FormSubmission::withoutWorkspaceScope()->sole()->lead_id)->toBe(Lead::withoutWorkspaceScope()->sole()->id);
    Exceptions::assertReported(RuntimeException::class);
});

it('keeps the submission when the lead cannot be made', function (): void {
    Exceptions::fake();
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');
    Lead::creating(static fn (): never => throw new RuntimeException('The leads table is unavailable.'));

    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertOk();

    expect(FormSubmission::withoutWorkspaceScope()->sole()->processed_at)->toBeNull()
        ->and(Lead::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('asks the visitor to try again when the submission cannot be stored', function (): void {
    Exceptions::fake();
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');
    app()->instance(Intake::class, new class implements Intake
    {
        public function record(IntakeSubmission $submission): IntakeResult
        {
            throw new RuntimeException('The database is down.');
        }
    });

    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])
        ->assertStatus(503)
        ->assertJsonPath('errors.form.0', __('forms.errors.failed', [], 'ar'));

    Exceptions::assertReported(RuntimeException::class);
});

it('opens WhatsApp to the owner with a summary when the form asks for it', function (): void {
    $website = intakeWebsite(arrange: fn (Website $website) => intakeEditSection($website, 'callback', ['after_submit' => 'whatsapp']));
    $section = intakeSection($website, 'callback');

    $whatsapp = (string) intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertOk()->json('whatsapp');

    expect($whatsapp)->toStartWith('https://wa.me/201001234567?text=')
        ->and(rawurldecode($whatsapp))->toContain('طلب مكالمة', 'الاسم: سارة أحمد', '01012345678');
});

it('does not take forms for a website that is not online', function (Closure $state): void {
    $website = intakeWebsite(publish: false);
    $section = intakeSection($website, 'callback');
    $state($website);

    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertNotFound();
    $this->post($this->endpoint, [...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertNotFound();

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'a draft' => [fn (): null => null],
    'unpublished' => [fn (Website $website): mixed => intakeInWorkspace(function () use ($website): void {
        app(PublishWebsite::class)->handle($website, test()->workspace->owner);
        app(UnpublishWebsite::class)->handle($website->fresh());
    })],
]);

it('takes a form only from its own website', function (): void {
    $website = intakeWebsite();
    $other = intakeWebsite(slug: 'omar', workspace: Workspace::factory()->create());
    $foreign = intakeSection($other, 'callback');

    intakeSend([...intakeEnvelope($website, $foreign), ...intakeAnswers('callback')])
        ->assertNotFound()
        ->assertJson(['ok' => false, 'message' => __('site.status.form_unavailable.message', [], 'ar')]);
    intakeSend([...intakeEnvelope($other, $foreign), ...intakeAnswers('callback')])->assertNotFound();

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('refuses a section the published website does not have, even if the draft has it', function (): void {
    $website = intakeWebsite(arrange: fn (Website $website): bool => intakeSection($website, 'consultation')->update(['is_visible' => false]));
    $section = intakeSection($website, 'consultation');
    intakeInWorkspace(fn (): bool => $section->update(['is_visible' => true]));

    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('consultation')])->assertNotFound();
    intakeSend([...intakeEnvelope($website, $section, [FormSchema::SECTION_INPUT => ['x' => 'y']]), ...intakeAnswers('consultation')])->assertNotFound();

    expect(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('draws and validates the published form, not the draft', function (): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');
    intakeInWorkspace(function () use ($website): void {
        intakeEditSection($website, 'callback', ['button_label' => 'Draft button', 'questions' => [['id' => 'q1', 'label' => 'Draft question', 'type' => 'short_text', 'required' => true, 'options' => '']]]);
        Service::factory()->create(['name' => ['ar' => 'خدمة جديدة', 'en' => 'New service']]);
    });

    $this->get($this->home)
        ->assertOk()
        ->assertSee(__('sections.defaults.callback.button_label', [], 'ar'))
        ->assertDontSee('Draft button')
        ->assertDontSee('Draft question')
        ->assertDontSee('<option value="'.Service::withoutWorkspaceScope()->latest('id')->value('id').'"', false);

    intakeSend([...intakeEnvelope($website, $section), ...intakeAnswers('callback')])->assertOk();
});

it('gives every form a fresh token in each response, cached page or not', function (): void {
    $website = intakeWebsite();
    $section = intakeSection($website, 'callback');

    $first = $this->get($this->home)->assertOk();
    $this->travel(5)->seconds();
    $second = $this->get($this->home)->assertOk();
    $firstToken = intakeTokenIn((string) $first->getContent(), $section);

    expect($first->getContent())->not->toContain('form-token:pending')->toContain('name="homepage"', 'action="'.route('sites.forms.store', ['site' => 'sara'], false).'"')
        ->and($firstToken)->not->toBe(intakeTokenIn((string) $second->getContent(), $section))
        ->and(app(FormTokens::class)->check($firstToken, $website->id, $section->id)->value)->toBe('valid')
        ->and($first->headers->get('ETag'))->toBe($second->headers->get('ETag'));
});

it('chooses the service of ?service= in the forms, without changing the page others get', function (): void {
    intakeWebsite();
    $service = intakeInWorkspace(fn (): Service => Service::query()->sole());
    $selected = '/<option value="'.$service->id.'"\s+selected/';

    expect($this->get($this->home.'?service='.$service->id)->assertOk()->getContent())->toMatch($selected)
        ->and($this->get($this->home)->assertOk()->getContent())->not->toMatch($selected)
        ->and($this->get($this->home.'?service=01unknownservice0000000000')->assertOk()->getContent())->not->toMatch($selected);
});
