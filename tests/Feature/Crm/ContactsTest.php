<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

it('lists the contacts, most recently active first, with how many leads each sent', function (): void {
    $older = Contact::factory()->create(['name' => 'Older Omar', 'last_activity_at' => now()->subDays(5)]);
    $newer = Contact::factory()->create(['name' => 'Newer Nadia', 'company' => 'Nadia Studio', 'last_activity_at' => now()]);
    Lead::factory()->count(2)->for($newer)->create();

    $this->get(route('contacts.index'))
        ->assertOk()
        ->assertSee('data-crm-nav', false)
        ->assertSee('href="'.route('contacts.index').'"', false)
        ->assertSeeInOrder(['Newer Nadia', 'Nadia Studio', 'Older Omar'])
        ->assertSeeText('2 leads')
        ->assertSee(route('contacts.show', $older));
});

it('finds contacts by name, email or phone', function (string $search, string $found): void {
    Contact::factory()->reachableAt('sara@example.com', '+201012345678')->create(['name' => 'Sara Ahmed']);
    Contact::factory()->reachableAt('omar@example.com', '+971501234567')->create(['name' => 'Omar Khaled']);

    $response = $this->get(route('contacts.index', ['q' => $search]))->assertOk()->assertSeeText($found);

    $response->assertDontSeeText($found === 'Sara Ahmed' ? 'Omar Khaled' : 'Sara Ahmed');
})->with([
    'name' => ['sara', 'Sara Ahmed'],
    'email' => ['OMAR@example', 'Omar Khaled'],
    'local phone' => ['01012345678', 'Sara Ahmed'],
    'Arabic-Indic digits' => ['٠٥٠١٢٣٤٥٦٧', 'Omar Khaled'],
]);

it('says when no contact matches the search', function (): void {
    Contact::factory()->create(['name' => 'Sara Ahmed']);

    $this->get(route('contacts.index', ['q' => 'nobody']))
        ->assertOk()
        ->assertSeeText(__('crm.contacts.no_match_title'))
        ->assertDontSeeText('Sara Ahmed');
});

it('edits a contact\'s details, reading the phone into E.164', function (): void {
    $contact = Contact::factory()->reachableAt('old@example.com', null)->create(['name' => 'Old Name']);

    $this->get(route('contacts.edit', $contact))->assertOk()->assertSee('value="old@example.com"', false);

    $this->put(route('contacts.update', $contact), [
        'name' => ' Sara Ahmed ',
        'email' => 'Sara@Example.com',
        'phone' => '010 1234 5678',
        'company' => 'Sara Studio',
        'lifecycle_stage' => 'customer',
    ])->assertRedirect(route('contacts.show', $contact))->assertSessionHas('status', __('crm.contacts.edit.saved'));

    expect($contact->refresh())
        ->name->toBe('Sara Ahmed')
        ->email->toBe('Sara@Example.com')
        ->email_normalized->toBe('sara@example.com')
        ->phone->toBe('010 1234 5678')
        ->phone_e164->toBe('+201012345678')
        ->company->toBe('Sara Studio')
        ->lifecycle_stage->toBe(ContactLifecycleStage::Customer);

    $this->get(route('contacts.show', $contact))->assertSeeText('Sara Studio');
});

it('refuses details it cannot keep', function (array $data, string $field): void {
    $contact = Contact::factory()->create(['name' => 'Sara Ahmed']);

    $this->put(route('contacts.update', $contact), [...['name' => 'Sara', 'lifecycle_stage' => 'lead'], ...$data])->assertInvalid([$field]);

    expect($contact->refresh()->name)->toBe('Sara Ahmed');
})->with([
    'a phone it cannot read' => [['phone' => '12'], 'phone'],
    'an email that is not one' => [['email' => 'not-an-email'], 'email'],
    'an unknown stage' => [['lifecycle_stage' => 'vip'], 'lifecycle_stage'],
    'no way to name or reach them' => [['name' => ' ', 'email' => null, 'phone' => null], 'name'],
]);

it('keeps the contacts list and details inside their workspace', function (): void {
    workspaceIsolation(fn (): Contact => Contact::factory()->create(['name' => 'Isolated Iman']))
        ->list(route('contacts.index'), fn (): string => 'Isolated Iman')
        ->view(fn (Contact $contact): string => route('contacts.edit', $contact))
        ->update(fn (Contact $contact): string => route('contacts.update', $contact), ['name' => 'Changed', 'lifecycle_stage' => 'lead'])
        ->assert();
});

it('keeps another workspace\'s contacts out of the search', function (): void {
    app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Contact => Contact::factory()->create(['name' => 'Elsewhere Sara']));

    $this->get(route('contacts.index', ['q' => 'sara']))->assertOk()->assertDontSeeText('Elsewhere Sara');
});

it('writes the contacts pages in Arabic', function (): void {
    app()->setLocale('ar');
    $contact = Contact::factory()->create(['name' => 'سارة']);
    Lead::factory()->count(3)->for($contact)->create();

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('contacts.index'))
        ->assertOk()
        ->assertSeeText('جهات التواصل')
        ->assertSeeText('3 طلبات')
        ->assertDontSee('crm.contacts.');

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('contacts.edit', $contact))
        ->assertOk()
        ->assertSeeText('تعديل جهة التواصل')
        ->assertDontSee('crm.contacts.');
});
