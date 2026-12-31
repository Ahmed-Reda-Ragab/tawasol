<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\LeadPriority;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Enums\LostReason;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use Illuminate\Support\Facades\DB;
use Tests\Support\IntakeSubmissions;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
    $this->website = Website::factory()->create();
});

function leadSourceLead(string $name, array $attributes = []): Lead
{
    return Lead::factory()->for(Contact::factory()->state(['name' => $name]))->create($attributes);
}

it('records where a lead came from', function (array $input, LeadSource $source): void {
    IntakeSubmissions::record($this->website, $input);

    expect(Lead::query()->sole()->source)->toBe($source);
})->with([
    'nothing known' => [[], LeadSource::Website],
    'the QR code' => [['source' => 'qr'], LeadSource::QrCode],
    'a shared link' => [['source' => 'direct'], LeadSource::Direct],
    'a campaign link' => [['utm' => ['utm_source' => 'instagram']], LeadSource::Campaign],
    'a campaign link opened with no page before it' => [['utm' => ['utm_campaign' => 'spring'], 'source' => 'direct'], LeadSource::Campaign],
    'empty campaign parameters' => [['utm' => ['utm_source' => ' ', 'utm_medium' => null]], LeadSource::Website],
    'a quote request in the directory' => [['formType' => 'quote_request'], LeadSource::Directory],
]);

it('keeps the source of a submission that waited in the spam folder', function (array $attributes, LeadSource $source): void {
    $held = FormSubmission::factory()->held(SpamReason::TooFast)->create(['website_id' => $this->website->id, ...$attributes]);

    $this->patch(route('spam.update', $held))->assertRedirect();

    expect(Lead::query()->sole()->source)->toBe($source);
})->with([
    'the QR code' => [['source' => LeadSource::QrCode], LeadSource::QrCode],
    'held before sources were recorded' => [['source' => null, 'utm_source' => 'instagram'], LeadSource::Campaign],
]);

it('takes the source of a lead added by hand, manual by default', function (array $input, LeadSource $source): void {
    $this->post(route('leads.store'), ['name' => 'Omar', 'phone' => '01012345678', ...$input])->assertRedirect();

    expect(Lead::query()->sole()->source)->toBe($source);
})->with([
    'not chosen' => [[], LeadSource::Manual],
    'a referral' => [['source' => 'referral'], LeadSource::Referral],
]);

it('lets the owner correct the source and set the priority', function (): void {
    $lead = leadSourceLead('Nour');

    $this->put(route('leads.details.update', $lead), ['source' => 'referral', 'priority' => 'high'])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.details.saved'));
    $this->put(route('leads.details.update', $lead), ['source' => 'tv', 'priority' => 'urgent'])->assertSessionHasErrors(['source', 'priority']);

    expect($lead->refresh())->source->toBe(LeadSource::Referral)->priority->toBe(LeadPriority::High);
    $this->get(route('leads.show', $lead))->assertOk()->assertSee('data-lead-priority="high"', false);
});

it('keeps the priority and source of a lead inside its workspace', function (): void {
    workspaceIsolation(fn (): Lead => Lead::factory()->create())
        ->update(fn (Lead $lead): string => route('leads.details.update', $lead), ['source' => 'referral', 'priority' => 'high'], 'PUT')
        ->assert();
});

it('filters the list and the board by source and priority', function (string $page): void {
    leadSourceLead('Nour Code', ['source' => LeadSource::QrCode]);
    leadSourceLead('Omar Urgent', ['priority' => LeadPriority::High]);

    $this->get(route($page, ['source' => 'qr']))->assertOk()->assertSee('Nour Code')->assertDontSee('Omar Urgent');
    $this->get(route($page, ['priority' => 'high']))->assertOk()->assertSee('Omar Urgent')->assertDontSee('Nour Code');
    $this->get(route($page, ['source' => 'nonsense']))->assertOk()->assertSee('Nour Code')->assertSee('Omar Urgent');
})->with(['leads.index', 'leads.board']);

it('keeps a ready reason for a lost lead, with the owner\'s details', function (): void {
    $lead = leadSourceLead('Nour');

    $this->patchJson(route('leads.update', $lead), ['status' => 'lost', 'lost_reason_code' => 'price', 'lost_reason' => 'Chose a cheaper studio'])->assertOk();

    expect($lead->refresh())->lost_reason_code->toBe(LostReason::Price)->lost_reason->toBe('Chose a cheaper studio');
    $this->get(route('leads.show', $lead))->assertSee(__('crm.activity.lost_reason', ['reason' => 'Price — Chose a cheaper studio']));

    $this->patchJson(route('leads.update', $lead), ['status' => 'negotiation', 'lost_reason_code' => 'price'])->assertOk();

    expect($lead->refresh())->status->toBe(LeadStatus::Negotiation)->lost_reason_code->toBeNull()->lost_reason->toBeNull();
    $this->get(route('leads.index'))->assertSee('Nour');
    $this->patchJson(route('leads.update', $lead), ['status' => 'lost', 'lost_reason_code' => 'weather'])->assertJsonValidationErrors('lost_reason_code');
});

it('works out the source of the leads that were there before', function (): void {
    $campaign = FormSubmission::factory()->create(['website_id' => $this->website->id, 'utm_medium' => 'social']);
    $leads = [
        'website' => leadSourceLead('A', ['message' => 'Kept as it was', 'status' => LeadStatus::Qualified]),
        'campaign' => leadSourceLead('B', ['submission_id' => $campaign->id]),
        'directory' => leadSourceLead('C', ['form_type' => 'quote_request']),
        'manual' => leadSourceLead('D', ['origin' => 'manual', 'form_type' => null]),
    ];
    $migration = require database_path('migrations/2026_12_31_193308_add_source_and_priority_to_leads_table.php');

    $migration->down();
    $migration->up();

    foreach ($leads as $source => $lead) {
        expect($lead->refresh()->source->value)->toBe($source);
    }

    expect($leads['website'])->message->toBe('Kept as it was')->status->toBe(LeadStatus::Qualified)->priority->toBe(LeadPriority::Normal);
})->skip(fn (): bool => DB::getDriverName() !== 'sqlite', 'MySQL commits the test\'s transaction when a table changes.');
