<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use Tests\Support\IntakeSubmissions;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A lead recorded through the intake from an Arabic service-request form on a
 * website named "Sara Studio"; any IntakeSubmission argument can be overridden.
 *
 * @param  array<string, mixed>  $overrides
 */
function leadPageRecordedLead(array $overrides = []): Lead
{
    $website = Website::factory()->create(['name' => 'Sara Studio']);

    $result = IntakeSubmissions::record($website, ['formType' => 'service_request', ...$overrides]);

    return Lead::query()->findOrFail($result->leadId);
}

it('shows the answers with the labels the visitor saw, not translations', function (): void {
    $lead = leadPageRecordedLead([
        'answers' => [
            ['key' => 'name', 'label' => 'الاسم', 'value' => 'سارة أحمد', 'type' => 'text'],
            ['key' => 'q_budget', 'label' => 'ما ميزانيتك التقريبية؟', 'value' => 'من 5000 إلى 10000', 'type' => 'choice'],
            ['key' => 'q_channels', 'label' => 'Preferred channels', 'value' => ['Phone', 'WhatsApp'], 'type' => 'choice'],
            ['key' => 'consent', 'label' => 'أوافق على التواصل معي', 'value' => true, 'type' => 'checkbox'],
            ['key' => 'company', 'label' => 'الشركة', 'value' => null, 'type' => 'text'],
            ['key' => 'message', 'label' => 'رسالتك', 'value' => "السطر الأول\nالسطر الثاني", 'type' => 'textarea'],
        ],
    ]);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('Service request')
        ->assertSeeInOrder(['الاسم', 'سارة أحمد', 'ما ميزانيتك التقريبية؟', 'من 5000 إلى 10000', 'Preferred channels', 'Phone, WhatsApp', 'أوافق على التواصل معي', 'Yes', 'الشركة', 'Not given', 'رسالتك'])
        ->assertSee('<span dir="auto" class="whitespace-pre-line">'."السطر الأول\nالسطر الثاني".'</span>', false)
        ->assertSee('<dt class="text-sm font-medium text-stone-500" dir="auto">ما ميزانيتك التقريبية؟</dt>', false);
});

it('offers call, WhatsApp and email actions to the contact', function (): void {
    $lead = leadPageRecordedLead(['name' => 'سارة أحمد', 'phone' => '010 1234 5678', 'email' => 'sara@example.com', 'locale' => 'ar']);

    $html = (string) $this->get(route('leads.show', $lead))->assertOk()->getContent();

    $greeting = rawurlencode('مرحبًا سارة أحمد، شكرًا لتواصلك معنا.');
    expect($html)
        ->toContain('href="tel:+201012345678"')
        ->toContain('href="https://wa.me/201012345678?text='.$greeting.'"')
        ->toMatch('#href="https://wa.me/[^"]+"\s+data-action="whatsapp"\s+target="_blank" rel="noopener noreferrer"#')
        ->toContain('href="mailto:sara@example.com"')
        ->toContain('<bdi dir="ltr">010 1234 5678</bdi>')
        ->toContain('<bdi dir="ltr">sara@example.com</bdi>');
});

it('greets the contact on WhatsApp in the language they wrote in', function (): void {
    $lead = leadPageRecordedLead(['name' => 'Sara', 'phone' => '+966 50 123 4567', 'locale' => 'en']);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('href="https://wa.me/966501234567?text='.rawurlencode('Hello Sara, thank you for getting in touch.').'"', false);
});

it('leaves out the actions a contact cannot be reached by', function (): void {
    enterWorkspace($this->workspace);
    $lead = Lead::factory()->for(Contact::factory()->reachableAt('sara@example.com', null)->state(['phone' => null]))->create();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('data-action="email"', false)
        ->assertDontSee('data-action="call"', false)
        ->assertDontSee('data-action="whatsapp"', false);
});

it('shows where the lead came from', function (): void {
    $service = Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $website = Website::factory()->inLanguage('ar')->create(['name' => 'Sara Studio']);
    $section = PageSection::factory()->for(WebsitePage::factory()->for($website), 'page')->create([
        'type' => 'contact',
        'content' => ['ar' => ['title' => 'راسلنا']],
    ]);

    $result = IntakeSubmissions::record($website, [
        'sectionId' => $section->id,
        'serviceId' => $service->id,
        'utm' => ['utm_source' => 'instagram', 'utm_campaign' => 'ramadan'],
        'referrer' => 'https://www.instagram.com/sara.studio/',
    ]);

    $this->get(route('leads.show', $result->leadId))
        ->assertOk()
        ->assertSeeInOrder([
            'Website', 'Sara Studio',
            'Section', __('editor.section_name', ['type' => __('sections.types.contact'), 'title' => 'راسلنا']),
            'Service', 'Logo design',
            'Visitor language', 'العربية',
            'Came from', 'https://www.instagram.com/sara.studio/',
            'Campaign source', 'instagram',
            'Campaign name', 'ramadan',
            'Received at',
        ])
        ->assertDontSee('Campaign medium');
});

it('escapes what the visitor wrote', function (): void {
    $lead = leadPageRecordedLead([
        'name' => '<img src=x onerror=alert(1)>',
        'answers' => [['key' => 'message', 'label' => '<b>Label</b>', 'value' => '<script>alert("x")</script>', 'type' => 'textarea']],
        'message' => '<script>alert("x")</script>',
    ]);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertDontSee('<script>alert("x")</script>', false)
        ->assertDontSee('<img src=x', false)
        ->assertDontSee('<b>Label</b>', false)
        ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
        ->assertSee('&lt;b&gt;Label&lt;/b&gt;', false);
});

it('lays the page out for a 375 px phone first', function (): void {
    $lead = leadPageRecordedLead();

    $html = (string) $this->get(route('leads.show', $lead))->assertOk()->getContent();

    expect($html)->toContain('role="group" aria-label="'.__('crm.show.actions').'" class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap"')
        ->toContain('min-h-11')
        ->toContain('class="grid gap-6 lg:grid-cols-3');
});

it('moves a lead to another status and writes who did it on the timeline', function (): void {
    $lead = leadPageRecordedLead();

    $this->patch(route('leads.update', $lead), ['status' => 'contacted'])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.status_updated'));

    $lead->refresh();
    expect($lead->status)->toBe(LeadStatus::Contacted)
        ->and($lead->status_changed_at)->not->toBeNull();
    expect(CrmActivity::query()->where('type', ActivityType::StatusChanged)->sole())
        ->lead_id->toBe($lead->id)
        ->contact_id->toBe($lead->contact_id)
        ->payload->toEqual(['from' => 'new', 'to' => 'contacted'])
        ->actor_id->toBe($this->workspace->owner->id);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSeeInOrder([
            __('crm.activity.status_changed', ['actor' => $this->workspace->owner->name, 'from' => 'New', 'to' => 'Contacted']),
            __('crm.activity.created', ['form' => 'Service request']),
        ]);
});

it('writes nothing when the status stays the same', function (): void {
    $lead = leadPageRecordedLead();

    $this->patch(route('leads.update', $lead), ['status' => 'new'])->assertRedirect(route('leads.show', $lead));

    expect(CrmActivity::query()->where('type', ActivityType::StatusChanged)->exists())->toBeFalse()
        ->and($lead->refresh()->status_changed_at)->toBeNull();
});

it('makes the contact a customer when the lead is won', function (): void {
    $lead = leadPageRecordedLead();

    $this->patch(route('leads.update', $lead), ['status' => 'won'])->assertRedirect();

    expect(Contact::query()->findOrFail($lead->contact_id)->lifecycle_stage)->toBe(ContactLifecycleStage::Customer);
});

it('refuses a status outside the pipeline', function (mixed $status): void {
    $lead = leadPageRecordedLead();

    $this->patchJson(route('leads.update', $lead), ['status' => $status])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    $this->from(route('leads.show', $lead))
        ->patch(route('leads.update', $lead), ['status' => $status])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHasErrors('status');

    expect($lead->refresh()->status)->toBe(LeadStatus::New);
})->with([
    'unknown' => 'archived',
    'missing' => null,
    'array' => [['won']],
]);
