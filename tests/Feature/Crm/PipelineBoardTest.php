<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Http\Controllers\LeadBoardController;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Support\Localization\LocalizedFormatter;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A lead from the named contact, in the given status.
 *
 * @param  array<string, mixed>  $attributes
 */
function pipelineBoardLead(string $name, LeadStatus $status = LeadStatus::New, array $attributes = []): Lead
{
    return Lead::factory()
        ->for(Contact::factory()->state(['name' => $name]))
        ->withStatus($status)
        ->create($attributes);
}

it('shows a column for every status with its leads and count', function (): void {
    pipelineBoardLead('Nour New');
    pipelineBoardLead('Omar New');
    pipelineBoardLead('Hala Qualified', LeadStatus::Qualified);
    pipelineBoardLead('Sami Won', LeadStatus::Won, ['value_amount' => 150050, 'currency' => 'EGP']);

    $html = (string) $this->get(route('leads.board'))
        ->assertOk()
        ->assertSeeInOrder(['New', 'Contacted', 'Interested', 'Proposal sent', 'Negotiation', 'Won', 'Lost'])
        ->assertSee("EGP\u{00A0}1,500.50")
        ->getContent();

    expect($html)
        ->toMatch('#data-column="new".*?data-column-count>2<.*?Nour New.*?data-column="contacted"#s')
        ->toMatch('#data-column="qualified".*?data-column-count>1<.*?Hala Qualified.*?data-column="proposal_sent"#s')
        ->toMatch('#data-column="won".*?Sami Won#s')
        ->toMatch('#data-column="lost".*?data-column-count>0<.*?<p data-column-empty class="[^"]*"\s*>\s*'.preg_quote(__('crm.board.empty_column'), '#').'#s');
});

it('puts the most recently moved leads first in a column', function (): void {
    pipelineBoardLead('Moved Long Ago', LeadStatus::Contacted, ['status_changed_at' => now()->subDays(3)]);
    pipelineBoardLead('Moved Just Now', LeadStatus::Contacted, ['status_changed_at' => now()->subMinute()]);

    $this->get(route('leads.board'))
        ->assertOk()
        ->assertSeeInOrder(['Moved Just Now', 'Moved Long Ago']);
});

it('gives every card a "Move to" form that works without JavaScript', function (): void {
    $lead = pipelineBoardLead('Nour New');

    $html = (string) $this->get(route('leads.board'))->assertOk()->getContent();

    expect($html)
        ->toContain('draggable="true"')
        ->toContain('data-update-url="'.route('leads.update', $lead).'"')
        ->toMatch('#<form\s+method="POST"\s+action="'.preg_quote(route('leads.update', $lead), '#').'"#')
        ->toContain('<label for="move-'.$lead->id.'" class="text-xs text-stone-500">')
        ->toContain('<option value="new" selected>New</option>');

    $this->from(route('leads.board'))
        ->patch(route('leads.update', $lead), ['status' => 'qualified'])
        ->assertRedirect(route('leads.board'))
        ->assertSessionHas('status', __('crm.status_updated'));

    expect($lead->refresh()->status)->toBe(LeadStatus::Qualified);
});

it('moves a card by fetch and answers with the lead\'s new state', function (): void {
    $lead = pipelineBoardLead('Nour New');

    $this->patchJson(route('leads.update', $lead), ['status' => 'proposal_sent'])
        ->assertOk()
        ->assertExactJson([
            'message' => __('crm.board.moved', ['name' => 'Nour New', 'status' => 'Proposal sent']),
            'lead' => [
                'id' => $lead->id,
                'status' => 'proposal_sent',
                'status_label' => 'Proposal sent',
                'value' => null,
                'lost_reason_code' => null,
                'lost_reason' => null,
            ],
        ]);

    expect(CrmActivity::query()->where('type', ActivityType::StatusChanged)->sole())
        ->lead_id->toBe($lead->id)
        ->payload->toEqual(['from' => 'new', 'to' => 'proposal_sent'])
        ->actor_id->toBe($this->workspace->owner->id);
});

it('keeps the value of a won lead in the workspace currency and writes it on the timeline', function (string $typed, int $minorUnits): void {
    $lead = pipelineBoardLead('Nour New');

    $this->patchJson(route('leads.update', $lead), ['status' => 'won', 'value' => $typed, 'lost_reason' => 'ignored'])
        ->assertOk()
        ->assertJsonPath('lead.value', (new LocalizedFormatter(Locale::English))->money($minorUnits, 'EGP'));

    $lead->refresh();
    expect($lead->status)->toBe(LeadStatus::Won)
        ->and($lead->value_amount)->toBe($minorUnits)
        ->and($lead->currency)->toBe('EGP')
        ->and($lead->lost_reason)->toBeNull()
        ->and($lead->closed_at)->not->toBeNull()
        ->and(Contact::query()->findOrFail($lead->contact_id)->lifecycle_stage)->toBe(ContactLifecycleStage::Customer);

    expect(CrmActivity::query()->where('type', ActivityType::StatusChanged)->sole()->payload)
        ->toEqual(['from' => 'new', 'to' => 'won', 'value' => $minorUnits, 'currency' => 'EGP']);
})->with([
    'whole' => ['1500', 150000],
    'with cents' => ['1500.5', 150050],
    'with a thousands separator' => ['15,000.75', 1500075],
    'in Arabic-Indic digits' => ['١٥٠٠٫٢٥', 150025],
    'zero' => ['0', 0],
]);

it('keeps the reason a lead was lost and writes it on the timeline', function (): void {
    $lead = pipelineBoardLead('Nour New', LeadStatus::Qualified);

    $this->patchJson(route('leads.update', $lead), ['status' => 'lost', 'lost_reason' => '  Chose a cheaper studio  ', 'value' => '900'])
        ->assertOk()
        ->assertJsonPath('lead.lost_reason', 'Chose a cheaper studio');

    $lead->refresh();
    expect($lead->lost_reason)->toBe('Chose a cheaper studio')
        ->and($lead->value_amount)->toBeNull()
        ->and($lead->closed_at)->not->toBeNull();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee(__('crm.activity.lost_reason', ['reason' => 'Chose a cheaper studio']));
});

it('lets the value and the reason be left out', function (string $status): void {
    $lead = pipelineBoardLead('Nour New');

    $this->patchJson(route('leads.update', $lead), ['status' => $status, 'value' => '', 'lost_reason' => ''])->assertOk();

    expect($lead->refresh())
        ->status->value->toBe($status)
        ->value_amount->toBeNull()
        ->lost_reason->toBeNull();
})->with(['won', 'lost']);

it('refuses a value that is not an amount', function (mixed $value): void {
    $lead = pipelineBoardLead('Nour New');

    $this->patchJson(route('leads.update', $lead), ['status' => 'won', 'value' => $value])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('value');

    expect($lead->refresh()->status)->toBe(LeadStatus::New)
        ->and(CrmActivity::query()->where('type', ActivityType::StatusChanged)->exists())->toBeFalse();
})->with([
    'negative' => '-5',
    'three decimals' => '10.555',
    'text' => 'a lot',
    'too large' => '1000000000',
    'comma as decimal mark' => '1500,5',
]);

it('refuses a reason longer than 500 characters', function (): void {
    $lead = pipelineBoardLead('Nour New');

    $this->patchJson(route('leads.update', $lead), ['status' => 'lost', 'lost_reason' => str_repeat('a', 501)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('lost_reason');
});

it('clears the value and reason when a closed lead is reopened, keeping them on the timeline', function (): void {
    $lead = pipelineBoardLead('Nour New');
    $this->patchJson(route('leads.update', $lead), ['status' => 'won', 'value' => '1500'])->assertOk();

    $this->patchJson(route('leads.update', $lead), ['status' => 'contacted'])->assertOk();

    expect($lead->refresh())
        ->value_amount->toBeNull()
        ->currency->toBeNull()
        ->closed_at->toBeNull();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee(__('crm.activity.won_value', ['value' => "EGP\u{00A0}1,500.00"]));
});

it('asks for the value or the reason in a modal before closing a lead', function (): void {
    pipelineBoardLead('Nour New');

    $html = (string) $this->get(route('leads.board'))->assertOk()->getContent();

    expect($html)
        ->toContain('x-on:open-modal.window="if ($event.detail === \'lead-outcome\') $el.showModal()"')
        ->toContain(__('crm.outcome.value_in', ['currency' => 'EGP']))
        ->toContain('name="lost_reason"')
        ->toContain('aria-live="polite"')
        ->toContain('x-data="leadBoard(');
});

it('applies the list\'s filters to the board but not its status', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);
    pipelineBoardLead('Tagged Won', LeadStatus::Won)->tags()->attach($vip);
    pipelineBoardLead('Plain New');

    $this->get(route('leads.board', ['tag' => $vip->id, 'status' => 'new']))
        ->assertOk()
        ->assertSee('Tagged Won')
        ->assertDontSee('Plain New');
});

it('limits each column and links to the full list of its status', function (): void {
    Lead::factory()
        ->count(LeadBoardController::COLUMN_LIMIT + 1)
        ->for(Contact::factory()->state(['name' => 'Repeat Visitor']))
        ->withStatus(LeadStatus::Contacted)
        ->create(['website_id' => null]);

    $html = (string) $this->get(route('leads.board'))
        ->assertOk()
        ->assertSee(__('crm.board.see_all', ['count' => LeadBoardController::COLUMN_LIMIT + 1]))
        ->assertSee('href="'.e(route('leads.index', ['status' => 'contacted'])).'"', false)
        ->getContent();

    expect(substr_count($html, 'data-lead-card'))->toBe(LeadBoardController::COLUMN_LIMIT);
});

it('lays the columns out in reading order and scrolls them sideways on phones', function (): void {
    app()->setLocale('ar');
    pipelineBoardLead('سارة أحمد');

    $html = (string) $this->withHeader('Accept-Language', 'ar')->get(route('leads.board'))->assertOk()->getContent();

    expect($html)
        ->toContain('dir="rtl"')
        ->toMatch('#class="relative -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto#')
        ->toContain('w-[85vw]')
        ->toContain('نقل إلى')
        ->toContain('مسار المبيعات');
});

it('explains where leads come from while there are none', function (): void {
    $this->get(route('leads.board'))
        ->assertOk()
        ->assertSee(__('crm.empty.title'))
        ->assertDontSee('data-board', false);
});

it('keeps the board inside its workspace', function (): void {
    workspaceIsolation(fn (): Lead => pipelineBoardLead('Isolated Visitor'))
        ->list(route('leads.board'), fn (Lead $lead): string => 'Isolated Visitor')
        ->update(fn (Lead $lead): string => route('leads.update', $lead), ['status' => 'won', 'value' => '100'], 'PATCH')
        ->assert();
});

it('sends guests to the sign-in page', function (): void {
    auth()->logout();

    $this->get(route('leads.board'))->assertRedirect(route('login'));
    $this->patchJson(route('leads.update', pipelineBoardLead('Nour New')), ['status' => 'won'])->assertUnauthorized();
});
