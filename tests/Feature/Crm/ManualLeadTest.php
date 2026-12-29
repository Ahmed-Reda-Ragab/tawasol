<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\SpamBlock;
use App\Modules\Notifications\Jobs\SendDelivery;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['name' => 'Sara Owner'])->save();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

it('shows a quick-add form that works on a phone', function (): void {
    Service::factory()->create(['name' => ['en' => 'Logo design', 'ar' => 'تصميم شعار']]);
    Service::factory()->inactive()->create(['name' => ['en' => 'Paused service', 'ar' => 'خدمة متوقفة']]);

    $this->get(route('leads.create'))
        ->assertOk()
        ->assertSee('action="'.route('leads.store').'"', false)
        ->assertSee('inputmode="tel"', false)
        ->assertSee('inputmode="email"', false)
        ->assertSee('Logo design')
        ->assertDontSee('Paused service');

    $this->get(route('leads.index'))->assertOk()->assertSee('href="'.route('leads.create').'"', false);
});

it('adds a contact and a lead by hand, with the first note and status, and alerts nobody', function (): void {
    Queue::fake();
    Event::fake([LeadCreated::class]);
    $service = Service::factory()->create();

    $response = $this->post(route('leads.store'), [
        'name' => ' Omar Client ',
        'phone' => '01012345678',
        'email' => 'Omar@Example.com',
        'service' => $service->id,
        'note' => 'Called about a logo.',
        'status' => 'contacted',
    ]);

    $lead = Lead::query()->sole();
    $response->assertRedirect(route('leads.show', $lead))->assertSessionHas('status', __('crm.manual.created'));
    expect($lead)
        ->origin->toBe(LeadOrigin::Manual)
        ->form_type->toBeNull()
        ->website_id->toBeNull()
        ->submission_id->toBeNull()
        ->service_id->toBe($service->id)
        ->status->toBe(LeadStatus::Contacted)
        ->and($lead->contact)
        ->name->toBe('Omar Client')
        ->phone_e164->toBe('+201012345678')
        ->email_normalized->toBe('omar@example.com')
        ->source_origin->toBe(LeadOrigin::Manual)
        ->source_website_id->toBeNull();
    expect(FormSubmission::query()->exists())->toBeFalse()
        ->and(CrmNote::query()->sole())->body->toBe('Called about a logo.')->lead_id->toBe($lead->id)
        ->and(CrmActivity::query()->where('type', ActivityType::Created)->sole()->actor_id)->toBe($this->workspace->owner->id)
        ->and(NotificationDelivery::query()->exists())->toBeFalse();
    Queue::assertNotPushed(SendDelivery::class);
    Event::assertNotDispatched(LeadCreated::class);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSeeInOrder([
            __('crm.activity.status_changed', ['actor' => 'Sara Owner', 'from' => 'New', 'to' => 'Contacted']),
            __('crm.activity.note_added', ['actor' => 'Sara Owner']),
            'Sara Owner added this lead by hand',
        ]);
});

it('adds the lead to the contact with the same phone or email', function (array $input): void {
    $contact = Contact::factory()->reachableAt('omar@example.com', '+201012345678')->create(['name' => 'Omar']);

    $this->post(route('leads.store'), ['name' => 'Omar Again', ...$input])->assertRedirect();

    expect(Contact::query()->count())->toBe(1)
        ->and(Lead::query()->sole()->contact_id)->toBe($contact->id)
        ->and($contact->refresh()->name)->toBe('Omar');
})->with([
    'phone' => [['phone' => '+20 101 234 5678']],
    'email' => [['email' => 'OMAR@example.com']],
]);

it('never matches another workspace\'s contact', function (): void {
    app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Contact => Contact::factory()->reachableAt('omar@example.com', null)->create());

    $this->post(route('leads.store'), ['name' => 'Omar', 'email' => 'omar@example.com'])->assertRedirect();

    expect(Lead::query()->sole()->contact->workspace_id)->toBe($this->workspace->id)
        ->and(Contact::query()->count())->toBe(1);
});

it('skips the spam checks for a lead the owner adds', function (): void {
    SpamBlock::factory()->create(['value' => 'omar@example.com']);

    $this->post(route('leads.store'), ['name' => 'Omar', 'email' => 'omar@example.com', 'note' => 'https://a.example https://b.example https://c.example'])->assertRedirect();

    expect(Lead::query()->count())->toBe(1);
});

it('refuses a quick-add without what it needs', function (array $data, array $errors): void {
    $this->from(route('leads.create'))->post(route('leads.store'), $data)->assertInvalid($errors);

    expect(Lead::query()->exists())->toBeFalse()
        ->and(Contact::query()->exists())->toBeFalse();
})->with([
    'no name' => [['phone' => '01012345678'], ['name']],
    'no phone or email' => [['name' => 'Omar'], ['phone', 'email']],
    'a phone that is not one' => [['name' => 'Omar', 'phone' => '12'], ['phone' => 'Enter a valid phone number']],
    'a malformed email' => [['name' => 'Omar', 'email' => 'omar@'], ['email']],
    'a paused service' => [fn (): array => ['name' => 'Omar', 'phone' => '01012345678', 'service' => Service::factory()->inactive()->create()->id], ['service']],
    'another workspace\'s service' => [fn (): array => ['name' => 'Omar', 'phone' => '01012345678', 'service' => app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): string => Service::factory()->create()->id)], ['service']],
    'an unknown status' => [['name' => 'Omar', 'phone' => '01012345678', 'status' => 'archived'], ['status']],
]);

it('goes through the Intake contract and stores no submission', function (): void {
    $result = app(Intake::class)->record(new IntakeSubmission(
        workspaceId: $this->workspace->id,
        websiteId: null,
        formType: null,
        locale: '',
        pageId: null,
        sectionId: null,
        serviceId: null,
        answers: [],
        name: 'Omar',
        email: null,
        phone: '01012345678',
        message: null,
        origin: IntakeSubmission::ORIGIN_MANUAL,
    ));

    expect($result->submissionId)->toBeNull()
        ->and($result->isSpam)->toBeFalse()
        ->and($result->leadId)->toBe(Lead::query()->sole()->id);
});

it('refuses a form submission without its form type', function (): void {
    new IntakeSubmission(workspaceId: $this->workspace->id, websiteId: null, formType: null, locale: 'ar', pageId: null, sectionId: null, serviceId: null, answers: [], name: null, email: null, phone: null, message: null);
})->throws(InvalidArgumentException::class, 'A form submission needs its form type.');

it('writes the quick-add form in Arabic, right to left', function (): void {
    app()->setLocale('ar');

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('leads.create'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSeeText('إضافة عميل محتمل');
});

it('sends guests to the sign-in page', function (): void {
    auth()->logout();

    $this->get(route('leads.create'))->assertRedirect(route('login'));
    $this->post(route('leads.store'), ['name' => 'Omar', 'phone' => '01012345678'])->assertRedirect(route('login'));

    expect(Lead::query()->exists())->toBeFalse();
});
