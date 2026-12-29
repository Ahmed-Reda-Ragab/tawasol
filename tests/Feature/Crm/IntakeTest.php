<?php

declare(strict_types=1);

use App\Exceptions\Tenancy\WorkspaceMismatch;
use App\Modules\Crm\DTOs\IntakeResult;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Tests\Support\IntakeSubmissions;

it('turns a clean submission into a contact and a new lead', function (FormType $type): void {
    enterWorkspace();
    $website = Website::factory()->create();
    Event::fake([LeadCreated::class]);

    $result = IntakeSubmissions::record($website, ['formType' => $type->value]);

    $submission = FormSubmission::query()->sole();
    $contact = Contact::query()->sole();
    $lead = Lead::query()->sole();
    expect($result)->toEqual(new IntakeResult($submission->id, $contact->id, $lead->id, isSpam: false));
    expect($lead)
        ->contact_id->toBe($contact->id)
        ->website_id->toBe($website->id)
        ->origin->toBe(LeadOrigin::Form)
        ->form_type->toBe($type)
        ->status->toBe(LeadStatus::New)
        ->submission_id->toBe($submission->id)
        ->message->toBe('أرغب في حجز استشارة.');
    expect($contact)
        ->name->toBe('سارة أحمد')
        ->email_normalized->toBe('sara@example.com')
        ->phone_e164->toBe('+201012345678')
        ->locale->toBe('ar')
        ->source_website_id->toBe($website->id);
    expect($submission)
        ->form_type->toBe($type)
        ->spam_verdict->toBe(SpamVerdict::Clean)
        ->contact_id->toBe($contact->id)
        ->lead_id->toBe($lead->id)
        ->processed_at->not->toBeNull();
    expect(CrmActivity::query()->sole())
        ->lead_id->toBe($lead->id)
        ->contact_id->toBe($contact->id)
        ->type->toBe(ActivityType::Created)
        ->actor_id->toBeNull();
    Event::assertDispatched(LeadCreated::class, fn (LeadCreated $event): bool => $event->leadId === $lead->id
        && $event->workspaceId === $website->workspace_id
        && $event->websiteId === $website->id
        && $event->formType === $type->value);
})->with(FormType::cases());

it('makes a new lead for every clean submission, even from the same visitor', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    IntakeSubmissions::record($website);
    IntakeSubmissions::record($website, ['formType' => 'callback']);

    expect(Contact::query()->count())->toBe(1)
        ->and(Lead::query()->pluck('form_type')->all())->toEqualCanonicalizing([FormType::Contact, FormType::Callback]);
});

it('keeps each answer with its label as the visitor saw it', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $answers = [
        ['key' => 'name', 'label' => 'الاسم الكريم', 'value' => 'سارة', 'type' => 'text'],
        ['key' => '01JGZ3V4Q8X2K7M5N9P0R6S1T3', 'label' => 'ما ميزانيتك؟', 'value' => ['أقل من ٥٠٠٠ جنيه'], 'type' => 'choice'],
        ['key' => 'consent', 'label' => 'أوافق على التواصل معي', 'value' => true, 'type' => 'yes_no'],
    ];

    IntakeSubmissions::record($website, ['answers' => $answers]);

    expect(FormSubmission::query()->sole()->answers)->toBe($answers);
});

it('stores only the key, label, value and type of an answer', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    IntakeSubmissions::record($website, ['answers' => [
        ['key' => 'message', 'label' => 'رسالتك', 'value' => '  مرحبًا  ', 'type' => 'textarea', 'html' => '<b>x</b>'],
    ]]);

    expect(FormSubmission::query()->sole()->answers)->toBe([
        ['key' => 'message', 'label' => 'رسالتك', 'value' => 'مرحبًا', 'type' => 'textarea'],
    ]);
});

it('encrypts the answers at rest', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    IntakeSubmissions::record($website);

    expect(FormSubmission::query()->sole()->getRawOriginal('answers'))
        ->not->toContain('سارة')
        ->not->toContain('sara@example.com');
});

it('keeps spam for the spam folder without a contact or a lead', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    Event::fake([LeadCreated::class]);

    $result = IntakeSubmissions::record($website, ['spamVerdict' => 'spam']);

    $submission = FormSubmission::query()->sole();
    expect($result)->toEqual(new IntakeResult($submission->id, contactId: null, leadId: null, isSpam: true));
    expect($submission)
        ->spam_verdict->toBe(SpamVerdict::Spam)
        ->processed_at->not->toBeNull();
    expect(Contact::query()->exists())->toBeFalse()
        ->and(Lead::query()->exists())->toBeFalse();
    Event::assertNotDispatched(LeadCreated::class);
});

it('still makes a lead from a suspect submission', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    $result = IntakeSubmissions::record($website, ['spamVerdict' => 'suspect']);

    expect($result->isSpam)->toBeFalse()
        ->and($result->leadId)->toBe(Lead::query()->sole()->id)
        ->and(FormSubmission::query()->sole()->spam_verdict)->toBe(SpamVerdict::Suspect);
});

it('keeps the submission and reports the error when the lead cannot be made', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    Exceptions::fake();
    Event::fake([LeadCreated::class]);
    $failure = new RuntimeException('The leads table is unavailable.');
    Lead::creating(static fn (): never => throw $failure);

    $result = IntakeSubmissions::record($website);

    $submission = FormSubmission::query()->sole();
    expect($result)->toEqual(new IntakeResult($submission->id, contactId: null, leadId: null, isSpam: false));
    expect($submission)
        ->processed_at->toBeNull()
        ->contact_id->toBeNull()
        ->lead_id->toBeNull();
    expect(Contact::query()->exists())->toBeFalse();
    Exceptions::assertReported(fn (RuntimeException $reported): bool => $reported === $failure);
    Event::assertNotDispatched(LeadCreated::class);
});

it('keeps the lead when a listener of LeadCreated fails', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    Exceptions::fake();
    $failure = new RuntimeException('The mail server is down.');
    Event::listen(LeadCreated::class, static fn (): never => throw $failure);

    $result = IntakeSubmissions::record($website);

    expect($result->leadId)->toBe(Lead::query()->sole()->id)
        ->and(FormSubmission::query()->sole()->processed_at)->not->toBeNull();
    Exceptions::assertReported(fn (RuntimeException $reported): bool => $reported === $failure);
});

it('announces a lead only once the transaction around it commits', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    Event::fake([LeadCreated::class]);

    DB::transaction(function () use ($website): void {
        IntakeSubmissions::record($website);

        Event::assertNotDispatched(LeadCreated::class);
    });

    Event::assertDispatched(LeadCreated::class);
});

it('never announces a lead whose transaction is rolled back', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    Event::fake([LeadCreated::class]);

    DB::beginTransaction();
    IntakeSubmissions::record($website);
    DB::rollBack();

    Event::assertNotDispatched(LeadCreated::class);
});

it('never stores a raw IP', function (string $ip): void {
    enterWorkspace();
    $website = Website::factory()->create();

    IntakeSubmissions::record($website, ['ipHash' => $ip]);

    expect(FormSubmission::query()->sole()->ip_hash)
        ->toMatch('/\A[0-9a-f]{64}\z/')
        ->not->toContain($ip);
})->with([
    'IPv4' => '203.0.113.7',
    'IPv6' => '2001:db8::1',
]);

it('stores an IP hash as it was given', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $hash = hash('sha256', 'salt|203.0.113.7');

    IntakeSubmissions::record($website, ['ipHash' => $hash]);

    expect(FormSubmission::query()->sole()->ip_hash)->toBe($hash);
});

it('keeps only the whitelisted UTM parameters', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    IntakeSubmissions::record($website, ['utm' => [
        'utm_source' => 'facebook',
        'utm_medium' => 'social',
        'utm_campaign' => 'ramadan',
        'utm_term' => '',
        'utm_content' => 'video',
        'gclid' => 'tracking-id',
        'email' => 'leak@example.com',
    ]]);

    $submission = FormSubmission::query()->sole();
    expect($submission->only(FormSubmission::UTM_KEYS))->toBe([
        'utm_source' => 'facebook',
        'utm_medium' => 'social',
        'utm_campaign' => 'ramadan',
        'utm_term' => null,
        'utm_content' => 'video',
    ]);
    expect(json_encode($submission->getAttributes()))
        ->not->toContain('tracking-id')
        ->not->toContain('leak@example.com');
});

it('keeps the referrer\'s origin and path only', function (string $referrer, ?string $stored): void {
    enterWorkspace();
    $website = Website::factory()->create();

    IntakeSubmissions::record($website, ['referrer' => $referrer]);

    expect(FormSubmission::query()->sole()->referrer)->toBe($stored);
})->with([
    'search page' => ['https://www.Google.com/search?q=sara%40example.com#top', 'https://www.google.com/search'],
    'with a port' => ['http://localhost:8000/ar', 'http://localhost:8000/ar'],
    'not a web page' => ['javascript:alert(1)', null],
    'not a URL' => ['facebook', null],
]);

it('shortens the user agent to 255 characters', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    IntakeSubmissions::record($website, ['userAgent' => str_repeat('a', 400)]);

    expect(FormSubmission::query()->sole()->user_agent)->toBe(str_repeat('a', 255));
});

it('repairs text the database would refuse instead of losing the lead', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    $result = IntakeSubmissions::record($website, ['name' => "Sara\xC3\x28\0", 'message' => "Hi\xFF"]);

    expect(Lead::query()->sole())
        ->id->toBe($result->leadId)
        ->message->toBe('Hi?');
});

it('never limits lead capture by the plan, even at every limit', function (): void {
    config([
        'plans.plans.free.limits' => array_map(static fn (): int => 0, config('plans.plans.free.limits')),
        'plans.plans.free.features' => array_map(static fn (): bool => false, config('plans.plans.free.features')),
    ]);
    enterWorkspace();
    $website = Website::factory()->create();

    $result = IntakeSubmissions::record($website);

    expect($result->leadId)->toBe(Lead::query()->sole()->id);
});

it('records into the website\'s workspace when none is current, as the public endpoint does', function (): void {
    $workspace = enterWorkspace();
    $website = Website::factory()->create();
    app(CurrentWorkspace::class)->forget();

    $result = IntakeSubmissions::record($website);

    expect(app(CurrentWorkspace::class)->has())->toBeFalse()
        ->and(Lead::withoutWorkspaceScope()->findOrFail($result->leadId)->workspace_id)->toBe($workspace->id)
        ->and(FormSubmission::withoutWorkspaceScope()->findOrFail($result->submissionId)->workspace_id)->toBe($workspace->id);
});

it('refuses a submission for another workspace than the current one', function (): void {
    $other = Workspace::factory()->create();
    $theirWebsite = app(CurrentWorkspace::class)->runAs($other->toContext(), fn (): Website => Website::factory()->create());
    enterWorkspace();

    expect(fn (): IntakeResult => IntakeSubmissions::record($theirWebsite))->toThrow(WorkspaceMismatch::class)
        ->and(FormSubmission::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('refuses an unknown form type or spam verdict', function (string $argument, string $value): void {
    enterWorkspace();
    $website = Website::factory()->create();

    expect(fn (): mixed => IntakeSubmissions::for($website, [$argument => $value]))->toThrow(InvalidArgumentException::class);
})->with([
    'form type' => ['formType', 'newsletter'],
    'spam verdict' => ['spamVerdict', 'maybe'],
]);
