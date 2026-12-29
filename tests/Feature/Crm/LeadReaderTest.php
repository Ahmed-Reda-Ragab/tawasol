<?php

declare(strict_types=1);

use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Tests\Support\IntakeSubmissions;

it('summarises a lead with its contact, answers and source', function (): void {
    enterWorkspace();
    $website = Website::factory()->create();
    $submission = IntakeSubmissions::for($website, ['formType' => 'callback', 'phone' => '010 1234 5678', 'locale' => 'en']);
    $result = app(Intake::class)->record($submission);

    $summary = app(LeadReader::class)->summary((string) $result->leadId);

    expect($summary)->toBeInstanceOf(LeadSummary::class)
        ->id->toBe($result->leadId)
        ->formType->toBe('callback')
        ->status->toBe('new')
        ->contactName->toBe('سارة أحمد')
        ->email->toBe('sara@example.com')
        ->phone->toBe('010 1234 5678')
        ->phoneE164->toBe('+201012345678')
        ->message->toBe('أرغب في حجز استشارة.')
        ->answers->toEqual($submission->answers)
        ->websiteId->toBe($website->id)
        ->locale->toBe('en');
    expect($summary?->createdAt->toIso8601String())->toBe(Lead::query()->findOrFail($result->leadId)->created_at?->toIso8601String());
});

it('still summarises a lead whose contact was deleted', function (): void {
    enterWorkspace();
    $lead = Lead::factory()->create();
    Contact::query()->findOrFail($lead->contact_id)->delete();

    expect(app(LeadReader::class)->summary($lead->id))
        ->contactName->not->toBeNull()
        ->answers->toBe([])
        ->locale->toBe('ar');
});

it('knows nothing of deleted leads, unknown ids or another workspace\'s leads', function (): void {
    $theirs = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Lead => Lead::factory()->create());
    enterWorkspace();
    $deleted = Lead::factory()->create();
    $deleted->delete();

    expect(app(LeadReader::class)->summary($theirs->id))->toBeNull()
        ->and(app(LeadReader::class)->summary($deleted->id))->toBeNull()
        ->and(app(LeadReader::class)->summary('01J00000000000000000000000'))->toBeNull();
});
