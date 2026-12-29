<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Crm\Models\Taggable;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->freezeSecond();
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['name' => 'Sara Owner'])->save();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * The contact kept and its duplicate, with leads (one deleted), notes, a submission,
 * activities and tags on the duplicate.
 *
 * @return array{kept: Contact, duplicate: Contact, vip: Tag, referral: Tag}
 */
function contactMergePair(): array
{
    $vip = Tag::factory()->create(['name' => 'VIP']);
    $referral = Tag::factory()->create(['name' => 'Referral']);

    $kept = Contact::factory()->reachableAt('sara@example.com', null)->create([
        'name' => 'Sara Ahmed',
        'company' => null,
        'first_seen_at' => now()->subDays(2),
        'last_activity_at' => now()->subDays(2),
    ]);
    $kept->tags()->attach($vip->id);

    $duplicate = Contact::factory()->reachableAt('sara.work@example.com', '+201012345678')->create([
        'name' => 'Sara A.',
        'company' => 'Sara Studio',
        'lifecycle_stage' => ContactLifecycleStage::Customer,
        'source_origin' => LeadOrigin::Manual,
        'first_seen_at' => now()->subDays(10),
        'last_activity_at' => now()->subDay(),
    ]);
    $duplicate->tags()->attach([$vip->id, $referral->id]);

    $leads = Lead::factory()->count(2)->for($duplicate)->create();
    Lead::factory()->for($duplicate)->create()->delete();
    CrmNote::factory()->create(['contact_id' => $duplicate->id]);
    CrmNote::factory()->forLead($leads[0])->create();
    FormSubmission::factory()->create(['contact_id' => $duplicate->id, 'lead_id' => $leads[0]->id]);
    test()->patch(route('leads.update', $leads[0]), ['status' => 'contacted']);

    return ['kept' => $kept, 'duplicate' => $duplicate, 'vip' => $vip, 'referral' => $referral];
}

it('suggests the contacts with the same email, phone or name, and finds others by search', function (): void {
    $contact = Contact::factory()->reachableAt('sara@example.com', '+201012345678')->create(['name' => 'Sara Ahmed']);
    Contact::factory()->reachableAt('SARA@example.com', null)->create(['name' => 'Same Email']);
    Contact::factory()->reachableAt(null, '+201012345678')->create(['name' => 'Same Phone']);
    Contact::factory()->reachableAt('other@example.com', null)->create(['name' => 'sara ahmed']);
    Contact::factory()->reachableAt('omar@example.com', '+971501234567')->create(['name' => 'Omar Khaled']);

    $this->get(route('contacts.show', $contact))->assertSee('href="'.route('contacts.merge.create', $contact).'"', false);

    $this->get(route('contacts.merge.create', $contact))
        ->assertOk()
        ->assertSeeText('Same Email')
        ->assertSeeText('Same Phone')
        ->assertSeeText('sara ahmed')
        ->assertDontSeeText('Omar Khaled');

    $this->get(route('contacts.merge.create', ['contact' => $contact, 'q' => '0501234567']))
        ->assertOk()
        ->assertSeeText('Omar Khaled')
        ->assertDontSeeText('Same Email');
});

it('previews what moves before merging', function (): void {
    ['kept' => $kept, 'duplicate' => $duplicate] = contactMergePair();
    $activities = CrmActivity::query()->where('contact_id', $duplicate->id)->count();

    $this->get(route('contacts.merge.create', ['contact' => $kept, 'duplicate' => $duplicate->id]))
        ->assertOk()
        ->assertSeeText('Sara A.')
        ->assertSeeText('2 leads')
        ->assertSeeText('2 notes')
        ->assertSeeText('1 form submission')
        ->assertSeeText(trans_choice('crm.merge.moves.activities', $activities, ['count' => $activities]))
        ->assertSeeText('1 new tag')
        ->assertSeeText('Details added to the kept contact: phone, company')
        ->assertSee('name="duplicate" value="'.$duplicate->id.'"', false);

    expect(Lead::query()->where('contact_id', $kept->id)->exists())->toBeFalse()
        ->and($duplicate->refresh()->trashed())->toBeFalse();
});

it('moves leads, notes, submissions, tags and activities to the kept contact, then deletes the duplicate', function (): void {
    ['kept' => $kept, 'duplicate' => $duplicate, 'vip' => $vip, 'referral' => $referral] = contactMergePair();
    $activities = CrmActivity::query()->where('contact_id', $duplicate->id)->count();

    $this->post(route('contacts.merge.store', $kept), ['duplicate' => $duplicate->id])
        ->assertRedirect(route('contacts.show', $kept))
        ->assertSessionHas('status', '"Sara A." was merged into this contact.');

    expect(Lead::withTrashed()->where('contact_id', $kept->id)->count())->toBe(3)
        ->and(Lead::withTrashed()->where('contact_id', $duplicate->id)->exists())->toBeFalse()
        ->and(CrmNote::query()->where('contact_id', $kept->id)->count())->toBe(2)
        ->and(FormSubmission::query()->where('contact_id', $kept->id)->count())->toBe(1)
        ->and(CrmActivity::query()->where('contact_id', $duplicate->id)->exists())->toBeFalse()
        ->and(CrmActivity::query()->where('contact_id', $kept->id)->count())->toBe($activities + 1)
        ->and($kept->refresh()->tags->pluck('id')->sort()->values()->all())->toEqual(collect([$vip->id, $referral->id])->sort()->values()->all())
        ->and(Taggable::query()->where('taggable_type', 'contact')->where('taggable_id', $kept->id)->count())->toBe(2)
        ->and(Taggable::query()->where('taggable_type', 'contact')->where('taggable_id', $duplicate->id)->exists())->toBeFalse()
        ->and(Contact::withTrashed()->findOrFail($duplicate->id)->trashed())->toBeTrue();

    expect($kept)
        ->name->toBe('Sara Ahmed')
        ->email->toBe('sara@example.com')
        ->phone_e164->toBe('+201012345678')
        ->company->toBe('Sara Studio')
        ->lifecycle_stage->toBe(ContactLifecycleStage::Customer)
        ->source_origin->toBe(LeadOrigin::Manual)
        ->and($kept->first_seen_at->toDateTimeString())->toBe(now()->subDays(10)->toDateTimeString())
        ->and($kept->last_activity_at?->toDateTimeString())->toBe(now()->subDay()->toDateTimeString());

    $merged = CrmActivity::query()->where('type', ActivityType::ContactMerged)->sole();
    expect($merged)
        ->contact_id->toBe($kept->id)
        ->lead_id->toBeNull()
        ->actor_id->toBe($this->workspace->owner->id)
        ->and($merged->payload)->toEqual(['duplicate_id' => $duplicate->id, 'name' => 'Sara A.', 'email' => 'sara.work@example.com', 'phone' => '+201012345678', 'leads' => 2, 'notes' => 2]);

    $this->get(route('contacts.show', $kept))
        ->assertOk()
        ->assertSeeText('Sara Owner merged "Sara A." into this contact')
        ->assertSeeText('Leads moved: 2 · Notes moved: 2 · sara.work@example.com · +201012345678');
    $this->get(route('contacts.show', $duplicate))->assertNotFound();
});

it('moves the duplicate\'s appointment requests to the kept contact', function (): void {
    ['kept' => $kept, 'duplicate' => $duplicate] = contactMergePair();
    $appointment = Appointment::factory()->create(['lead_id' => Lead::factory()->for($duplicate)->create()->id]);

    expect($appointment->contact_id)->toBe($duplicate->id);

    $this->post(route('contacts.merge.store', $kept), ['duplicate' => $duplicate->id])->assertRedirect(route('contacts.show', $kept));

    expect($appointment->fresh()->contact_id)->toBe($kept->id)
        ->and($appointment->fresh()->lead->contact_id)->toBe($kept->id);
});

it('merges a duplicate only once', function (): void {
    ['kept' => $kept, 'duplicate' => $duplicate] = contactMergePair();

    $this->post(route('contacts.merge.store', $kept), ['duplicate' => $duplicate->id])->assertRedirect(route('contacts.show', $kept));
    $this->post(route('contacts.merge.store', $kept), ['duplicate' => $duplicate->id])
        ->assertRedirect(route('contacts.merge.create', $kept))
        ->assertSessionHasErrors(['duplicate' => __('crm.merge.gone')]);

    expect(CrmActivity::query()->where('type', ActivityType::ContactMerged)->count())->toBe(1);
});

it('never merges a contact into itself or takes another workspace\'s contact', function (): void {
    $kept = Contact::factory()->create(['name' => 'Sara Ahmed']);
    $elsewhere = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), function (): Contact {
        $contact = Contact::factory()->create(['name' => 'Elsewhere Eman']);
        Lead::factory()->for($contact)->create();

        return $contact;
    });

    foreach ([$kept->id, $elsewhere->id] as $duplicateId) {
        $this->post(route('contacts.merge.store', $kept), ['duplicate' => $duplicateId])
            ->assertSessionHasErrors(['duplicate' => __('crm.merge.gone')]);
    }

    $this->get(route('contacts.merge.create', ['contact' => $kept, 'duplicate' => $elsewhere->id]))
        ->assertOk()
        ->assertDontSeeText('Elsewhere Eman')
        ->assertDontSee('name="duplicate"', false);

    expect(Contact::withoutWorkspaceScope()->findOrFail($elsewhere->id)->trashed())->toBeFalse()
        ->and(Lead::withoutWorkspaceScope()->where('contact_id', $elsewhere->id)->count())->toBe(1)
        ->and(DB::table('crm_activities')->where('type', 'contact_merged')->exists())->toBeFalse();
});

it('keeps merging inside the workspace', function (): void {
    workspaceIsolation(fn (): Contact => Contact::factory()->create(['name' => 'Isolated Iman']))
        ->view(fn (Contact $contact): string => route('contacts.merge.create', $contact))
        ->update(fn (Contact $contact): string => route('contacts.merge.store', $contact), fn (Contact $contact): array => ['duplicate' => $contact->id], 'POST')
        ->assert();
});

it('writes the merge page in Arabic', function (): void {
    app()->setLocale('ar');
    ['kept' => $kept, 'duplicate' => $duplicate] = contactMergePair();

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('contacts.merge.create', ['contact' => $kept, 'duplicate' => $duplicate->id]))
        ->assertOk()
        ->assertSeeText('ما الذي سينتقل')
        ->assertSeeText('طلبان')
        ->assertDontSee('crm.merge.');
});
