<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Platform\Models\AdminAuditLog;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['locale' => 'en', 'name' => 'Sara Mansour'])->save();
    $this->actingAs($this->workspace->owner);
});

/**
 * A contact with two leads, each from a form submission with answers.
 *
 * @return array{0: Contact, 1: Lead, 2: Lead}
 */
function contactErasureContact(): array
{
    $contact = Contact::factory()->create([
        'name' => 'Nour Hassan', 'email' => 'nour@example.com', 'email_normalized' => 'nour@example.com',
        'phone' => '0100 123 4567', 'phone_e164' => '+201001234567',
    ]);
    $leads = [];

    foreach ([LeadStatus::New, LeadStatus::Won] as $status) {
        $submission = FormSubmission::factory()->create([
            'contact_id' => $contact->id,
            'answers' => [['key' => 'message', 'label' => 'Message', 'value' => 'Call me on 0100 123 4567', 'type' => 'textarea']],
            'referrer' => 'https://example.com/nour',
        ]);
        $leads[] = Lead::factory()->for($contact)->create(['submission_id' => $submission->id, 'status' => $status, 'message' => 'Call me on 0100 123 4567']);
    }

    return [$contact, ...$leads];
}

function contactErasureLeadId(Contact $contact): string
{
    return (string) Lead::withoutWorkspaceScope()->where('contact_id', $contact->id)->value('id');
}

it('erases the contact from all their leads and answers, keeps the leads for the counts, and audits it', function (): void {
    [$contact, $first, $second] = contactErasureContact();

    $this->post(route('leads.contact-erasure.store', $first), ['password' => 'password'])
        ->assertRedirect(route('leads.show', $first))
        ->assertSessionHas('status');

    $contact->refresh();
    expect($contact->only(['name', 'email', 'email_normalized', 'phone', 'phone_e164']))->toBe([
        'name' => null, 'email' => null, 'email_normalized' => null, 'phone' => null, 'phone_e164' => null,
    ])
        ->and($contact->isErased())->toBeTrue()
        ->and(Lead::query()->where('contact_id', $contact->id)->count())->toBe(2)
        ->and(Lead::query()->where('contact_id', $contact->id)->whereNotNull('message')->exists())->toBeFalse()
        ->and($second->fresh()->status)->toBe(LeadStatus::Won);

    foreach (FormSubmission::query()->where('contact_id', $contact->id)->get() as $submission) {
        expect($submission->answers)->toBe([])
            ->and($submission->only(['ip_hash', 'user_agent', 'referrer']))->toBe(['ip_hash' => null, 'user_agent' => null, 'referrer' => null]);
    }

    $activities = CrmActivity::query()->where('type', ActivityType::ContactErased)->get();
    expect($activities->pluck('lead_id')->sort()->values()->all())->toBe(collect([$first->id, $second->id])->sort()->values()->all())
        ->and($activities->pluck('actor_id')->unique()->all())->toBe([$this->workspace->owner_id]);

    $audit = AdminAuditLog::query()->sole();
    expect($audit->action)->toBe('crm.contact_erased')
        ->and($audit->actor_id)->toBe($this->workspace->owner_id)
        ->and($audit->subject_type)->toBe('contact')
        ->and($audit->subject_id)->toBe($contact->id)
        ->and($audit->meta)->toEqual(['leads' => 2, 'submissions' => 2, 'files' => 0, 'notes' => 0, 'appointments' => 0, 'merged_contacts' => 0]);
});

it('erases the notes about the contact and the notes of their appointment requests, and keeps the appointments and tags', function (): void {
    [$contact, $first] = contactErasureContact();
    CrmNote::factory()->create(['contact_id' => $contact->id, 'lead_id' => $first->id, 'author_id' => $this->workspace->owner_id, 'body' => 'Lives near Nasr City']);
    CrmNote::factory()->create(['contact_id' => $contact->id, 'author_id' => $this->workspace->owner_id, 'body' => 'Prefers WhatsApp after 6 pm']);
    $appointment = Appointment::factory()->create(['lead_id' => $first->id, 'notes' => 'My number is 0100 123 4567']);
    $tag = Tag::factory()->create(['name' => 'VIP']);
    $contact->tags()->attach($tag->id, ['workspace_id' => $this->workspace->id]);
    $otherNote = CrmNote::factory()->create(['body' => 'About someone else']);

    $this->post(route('leads.contact-erasure.store', $first), ['password' => 'password'])->assertRedirect(route('leads.show', $first));

    expect(CrmNote::query()->where('contact_id', $contact->id)->exists())->toBeFalse()
        ->and($otherNote->fresh())->not->toBeNull()
        ->and($appointment->fresh())->not->toBeNull()
        ->and($appointment->fresh()->notes)->toBeNull()
        ->and($appointment->fresh()->preferred_date->toDateString())->toBe($appointment->preferred_date->toDateString())
        ->and($contact->fresh()->tags->pluck('name')->all())->toBe(['VIP'])
        ->and(AdminAuditLog::query()->sole()->meta)->toEqual(['leads' => 2, 'submissions' => 2, 'files' => 0, 'notes' => 2, 'appointments' => 1, 'merged_contacts' => 0]);
});

it('erases the company and the contacts merged into this one, keeping only the merge counts', function (): void {
    [$contact, $first] = contactErasureContact();
    $contact->forceFill(['company' => 'Hassan Trading'])->save();
    $duplicate = Contact::factory()->create(['name' => 'Nour H.', 'email' => 'nour.work@example.com', 'email_normalized' => 'nour.work@example.com', 'phone_e164' => '+201098765432']);
    Lead::factory()->for($duplicate)->create();
    $this->post(route('contacts.merge.store', $contact), ['duplicate' => $duplicate->id])->assertRedirect(route('contacts.show', $contact));

    $this->post(route('leads.contact-erasure.store', $first), ['password' => 'password'])->assertRedirect(route('leads.show', $first));

    $merged = CrmActivity::query()->where('type', ActivityType::ContactMerged)->sole();
    expect($contact->fresh()->company)->toBeNull()
        ->and(Contact::withTrashed()->findOrFail($duplicate->id)->only(['name', 'email', 'email_normalized', 'phone', 'phone_e164', 'company']))->toBe([
            'name' => null, 'email' => null, 'email_normalized' => null, 'phone' => null, 'phone_e164' => null, 'company' => null,
        ])
        ->and(Contact::withTrashed()->findOrFail($duplicate->id)->isErased())->toBeTrue()
        ->and($merged->payload)->toMatchArray(['name' => null, 'email' => null, 'phone' => null, 'erased' => true, 'leads' => 1])
        ->and(AdminAuditLog::query()->where('action', 'crm.contact_erased')->sole()->meta)->toMatchArray(['leads' => 3, 'merged_contacts' => 1]);

    $this->get(route('contacts.show', $contact))
        ->assertOk()
        ->assertSeeText('merged "Erased contact" into this contact')
        ->assertDontSeeText('Nour H.')
        ->assertDontSeeText('nour.work@example.com');
});

it('shows the erased contact on the lead page and in the inbox, without the erase form', function (): void {
    [, $lead] = contactErasureContact();

    $this->get(route('leads.show', $lead))->assertOk()->assertSee(route('leads.contact-erasure.store', $lead));

    $this->post(route('leads.contact-erasure.store', $lead), ['password' => 'password']);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSeeText('Erased contact')
        ->assertSeeText('Sara Mansour erased the contact\'s details')
        ->assertSeeText('This contact\'s details were erased on')
        ->assertDontSee(route('leads.contact-erasure.store', $lead))
        ->assertDontSeeText('Nour Hassan')
        ->assertDontSeeText('0100 123 4567');
    $this->get(route('leads.index'))->assertOk()->assertSeeText('Erased contact')->assertDontSeeText('Nour Hassan');
});

it('refuses a wrong password and erases nothing', function (): void {
    [$contact, $lead] = contactErasureContact();

    $this->from(route('leads.show', $lead))
        ->post(route('leads.contact-erasure.store', $lead), ['password' => 'not-my-password'])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHasErrorsIn('contactErasure', 'password');

    expect($contact->fresh()->name)->toBe('Nour Hassan')
        ->and($contact->fresh()->isErased())->toBeFalse()
        ->and(AdminAuditLog::query()->count())->toBe(0);
});

it('leaves the other contacts alone', function (): void {
    [, $lead] = contactErasureContact();
    $other = Contact::factory()->create(['name' => 'Hala Said']);
    $otherLead = Lead::factory()->for($other)->create(['message' => 'Hello']);

    $this->post(route('leads.contact-erasure.store', $lead), ['password' => 'password']);

    expect($other->fresh()->name)->toBe('Hala Said')
        ->and($otherLead->fresh()->message)->toBe('Hello');
});

it('keeps the erasure inside the workspace', function (): void {
    workspaceIsolation(fn (): Contact => Lead::factory()->for(Contact::factory()->state(['name' => 'Isolated Visitor']))->create()->contact)
        ->view(fn (Contact $contact): string => route('leads.show', contactErasureLeadId($contact)))
        ->update(fn (Contact $contact): string => route('leads.contact-erasure.store', contactErasureLeadId($contact)), ['password' => 'password'], 'POST')
        ->assert();
});
