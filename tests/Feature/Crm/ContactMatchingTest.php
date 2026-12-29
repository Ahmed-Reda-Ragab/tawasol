<?php

declare(strict_types=1);

use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Tests\Support\IntakeSubmissions;

it('matches a contact by email, whatever its case and spacing', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $contact = Contact::factory()->reachableAt('sara@example.com', null)->create();

    $result = IntakeSubmissions::record($website, ['email' => '  Sara@Example.COM ', 'phone' => null]);

    expect($result->contactId)->toBe($contact->id)
        ->and(Contact::query()->count())->toBe(1);
});

it('keeps the dots of a Gmail address, so they name another contact', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $contact = Contact::factory()->reachableAt('s.ara@gmail.com', null)->create();

    $result = IntakeSubmissions::record($website, ['email' => 'sara@gmail.com', 'phone' => null]);

    expect($result->contactId)->not->toBe($contact->id)
        ->and(Contact::query()->count())->toBe(2);
});

it('matches a contact by phone, however the number is written', function (string $phone): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $contact = Contact::factory()->reachableAt(null, '+201012345678')->create();

    $result = IntakeSubmissions::record($website, ['email' => 'new@example.com', 'phone' => $phone]);

    expect($result->contactId)->toBe($contact->id)
        ->and(Contact::query()->count())->toBe(1);
})->with([
    'national' => '01012345678',
    'international' => '+20 10 1234 5678',
    'Arabic-Indic digits' => '٠١٠١٢٣٤٥٦٧٨',
]);

it('matches a contact by email and phone together', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $contact = Contact::factory()->reachableAt('sara@example.com', '+201012345678')->create();

    $result = IntakeSubmissions::record($website, ['email' => 'sara@example.com', 'phone' => '01012345678']);

    expect($result->contactId)->toBe($contact->id)
        ->and(Contact::query()->count())->toBe(1);
});

it('prefers the email match when the email and the phone point to different contacts', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    Contact::factory()->reachableAt(null, '+201012345678')->create();
    $byEmail = Contact::factory()->reachableAt('sara@example.com', null)->create();

    $result = IntakeSubmissions::record($website, ['email' => 'sara@example.com', 'phone' => '01012345678']);

    expect($result->contactId)->toBe($byEmail->id);
});

it('reads a phone without a country code in the configured region', function (): void {
    config(['crm.phone_region' => 'SA']);
    enterWorkspace();
    $website = Website::factory()->create();

    $result = IntakeSubmissions::record($website, ['phone' => '0501234567']);

    expect(Contact::query()->findOrFail($result->contactId)->phone_e164)->toBe('+966501234567');
});

it('adds the details a matched contact was missing', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $contact = Contact::factory()->reachableAt('sara@example.com', null)->create(['name' => null, 'locale' => null]);

    IntakeSubmissions::record($website, ['name' => 'سارة أحمد', 'phone' => '01012345678', 'locale' => 'en']);

    expect($contact->fresh())
        ->name->toBe('سارة أحمد')
        ->phone->toBe('01012345678')
        ->phone_e164->toBe('+201012345678')
        ->locale->toBe('en');
});

it('never replaces or blanks what a matched contact already has', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $contact = Contact::factory()->reachableAt('sara@example.com', '+201012345678')->create(['name' => 'Sara', 'locale' => 'ar']);

    IntakeSubmissions::record($website, ['name' => null, 'email' => 'SARA@example.com', 'phone' => '01112345678', 'locale' => 'en']);

    expect($contact->fresh())
        ->name->toBe('Sara')
        ->email->toBe('sara@example.com')
        ->phone_e164->toBe('+201012345678')
        ->locale->toBe('ar');
});

it('never matches a contact of another workspace', function (): void {
    $other = Workspace::factory()->create();
    $theirs = app(CurrentWorkspace::class)->runAs(
        $other->toContext(),
        fn (): Contact => Contact::factory()->reachableAt('sara@example.com', '+201012345678')->create(),
    );
    enterWorkspace();
    $website = Website::factory()->create();

    $result = IntakeSubmissions::record($website);

    expect($result->contactId)->not->toBe($theirs->id)
        ->and(Lead::query()->sole()->contact_id)->toBe($result->contactId)
        ->and(Lead::withoutWorkspaceScope()->where('contact_id', $theirs->id)->exists())->toBeFalse();
});

it('gives a visitor without an email or a readable phone a contact of their own', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();

    $first = IntakeSubmissions::record($website, ['email' => null, 'phone' => 'call me']);
    $second = IntakeSubmissions::record($website, ['email' => null, 'phone' => 'call me']);

    expect($first->contactId)->not->toBe($second->contactId)
        ->and(Contact::query()->pluck('phone')->all())->toBe(['call me', 'call me']);
});
