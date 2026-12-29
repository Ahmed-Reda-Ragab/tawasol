<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

it('shows how to reach the contact and every lead they sent, newest first', function (): void {
    $contact = Contact::factory()->reachableAt('sara@example.com', '+201012345678')->create([
        'name' => 'Sara Ahmed',
        'lifecycle_stage' => ContactLifecycleStage::Customer,
    ]);
    $website = Website::factory()->create(['name' => 'Sara Studio']);
    $older = Lead::factory()->for($contact)->ofType(FormType::Callback)->create(['website_id' => $website->id, 'created_at' => now()->subDays(3)]);
    $newer = Lead::factory()->for($contact)->ofType(FormType::ServiceRequest)->withStatus(LeadStatus::Won)->create(['website_id' => $website->id]);

    $this->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSee('Sara Ahmed')
        ->assertSee(__('crm.lifecycle.customer'))
        ->assertSee('<bdi dir="ltr">sara@example.com</bdi>', false)
        ->assertSee('href="tel:+201012345678"', false)
        ->assertSeeInOrder([
            route('leads.show', $newer), 'Service request', 'Won', 'Sara Studio',
            route('leads.show', $older), 'Callback request', 'New',
        ]);
});

it('shows one timeline of the contact and their leads, each entry linked to its lead', function (): void {
    $lead = Lead::factory()->for(Contact::factory()->state(['name' => 'Sara Ahmed']))->create();
    $this->patch(route('leads.update', $lead), ['status' => 'contacted']);

    $this->get(route('contacts.show', $lead->contact))
        ->assertOk()
        ->assertSee(__('crm.activity.status_changed', ['actor' => $this->workspace->owner->name, 'from' => 'New', 'to' => 'Contacted']))
        ->assertSee('href="'.route('leads.show', $lead).'" class="font-medium text-brand-700 hover:underline"', false);
});

it('is linked from the lead\'s page, unless the contact was deleted', function (): void {
    $lead = Lead::factory()->create();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('href="'.route('contacts.show', $lead->contact).'"', false);

    $lead->contact->delete();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertDontSee('data-lead="contact-link"', false);

    $this->get(route('contacts.show', $lead->contact_id))->assertNotFound();
});

it('writes the contact page in Arabic, right to left', function (): void {
    app()->setLocale('ar');
    $lead = Lead::factory()->for(Contact::factory()->state(['name' => 'سارة أحمد']))->create();

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('contacts.show', $lead->contact))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('<dd class="break-words text-stone-900" dir="auto">سارة أحمد</dd>', false)
        ->assertSee('طلبات جهة التواصل هذه');
});

it('keeps contacts inside their workspace', function (): void {
    workspaceIsolation(fn (): Contact => Lead::factory()->create()->contact)
        ->view(fn (Contact $contact): string => route('contacts.show', $contact))
        ->assert();
});

it('sends guests to the sign-in page', function (): void {
    $contact = Contact::factory()->create();
    auth()->logout();

    $this->get(route('contacts.show', $contact))->assertRedirect(route('login'));
});
