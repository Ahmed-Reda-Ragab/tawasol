<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use Tests\Support\IntakeSubmissions;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A lead from the named contact, received the given number of minutes ago.
 *
 * @param  array<string, mixed>  $attributes
 */
function leadsInboxLead(string $name, int $minutesAgo = 0, array $attributes = []): Lead
{
    return Lead::factory()
        ->for(Contact::factory()->state(['name' => $name]))
        ->create(['created_at' => now()->subMinutes($minutesAgo), ...$attributes]);
}

it('sends guests to the sign-in page', function (): void {
    auth()->logout();

    $this->get(route('leads.index'))->assertRedirect(route('login'));
});

it('explains where leads come from while there are none', function (): void {
    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSee(__('crm.empty.title'))
        ->assertDontSee(__('crm.filters.statuses'));
});

it('never lists spam, which makes no lead', function (): void {
    IntakeSubmissions::record(Website::factory()->create(), ['name' => 'Spam Bot', 'spamVerdict' => 'spam']);

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSee(__('crm.empty.title'))
        ->assertDontSee('Spam Bot');
});

it('lists leads newest first, 20 to a page', function (): void {
    $website = Website::factory()->create();

    foreach (range(1, 21) as $age) {
        leadsInboxLead(sprintf('Person %02d', $age), $age, ['website_id' => $website->id]);
    }

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSeeInOrder(['Person 01', 'Person 02', 'Person 20'])
        ->assertDontSee('Person 21');

    $this->get(route('leads.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Person 21')
        ->assertDontSee('Person 20');
});

it('shows each lead\'s name, form type, first message line, website, time and status', function (): void {
    $website = Website::factory()->create(['name' => 'Sara Studio']);
    leadsInboxLead('Sara Ahmed', 5, [
        'website_id' => $website->id,
        'form_type' => FormType::ServiceRequest,
        'status' => LeadStatus::Contacted,
        'message' => "I need a new logo.\nAnd business cards.",
    ]);

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSee('Sara Ahmed')
        ->assertSee('Service request')
        ->assertSee('I need a new logo.')
        ->assertDontSee('And business cards.')
        ->assertSee('Sara Studio')
        ->assertSee('5 minutes ago')
        ->assertSee('Contacted');
});

it('filters by status and counts the leads in each one', function (): void {
    leadsInboxLead('Nour New');
    leadsInboxLead('Omar New', 1);
    leadsInboxLead('Hala Contacted', 2, ['status' => LeadStatus::Contacted]);

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSeeInOrder(['All', '3', 'New', '2', 'Contacted', '1', 'Interested', '0']);

    $html = (string) $this->get(route('leads.index', ['status' => 'contacted']))
        ->assertOk()
        ->assertSee('Hala Contacted')
        ->assertDontSee('Nour New')
        ->getContent();

    expect($html)->toMatch('#href="'.preg_quote(e(route('leads.index', ['status' => 'contacted'])), '#').'"\s+aria-current="page"#');
});

it('ignores a status filter outside the pipeline', function (): void {
    leadsInboxLead('Nour New');

    $this->get(route('leads.index', ['status' => 'archived']))
        ->assertOk()
        ->assertSee('Nour New');
});

it('filters by website, keeping the status filter', function (): void {
    $clinic = Website::factory()->create(['name' => 'Clinic site']);
    $studio = Website::factory()->create(['name' => 'Studio site']);
    leadsInboxLead('Clinic Visitor', 0, ['website_id' => $clinic->id]);
    leadsInboxLead('Studio Visitor', 1, ['website_id' => $studio->id]);
    leadsInboxLead('Studio Client', 2, ['website_id' => $studio->id, 'status' => LeadStatus::Won]);

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSee('<option value="'.$clinic->id.'" >Clinic site</option>', false)
        ->assertSee('Studio site');

    $this->get(route('leads.index', ['website' => $studio->id, 'status' => 'new']))
        ->assertOk()
        ->assertSee('Studio Visitor')
        ->assertDontSee('Clinic Visitor')
        ->assertDontSee('Studio Client')
        ->assertSee('href="'.e(route('leads.index', ['status' => 'won', 'website' => $studio->id])).'"', false);

    $this->get(route('leads.index', ['website' => '01J00000000000000000000000']))
        ->assertOk()
        ->assertSee('Clinic Visitor')
        ->assertSee('Studio Visitor');
});

it('offers a way back when a filter matches nothing', function (): void {
    leadsInboxLead('Nour New');

    $this->get(route('leads.index', ['status' => 'lost']))
        ->assertOk()
        ->assertSee(__('crm.empty.filtered_title'))
        ->assertSee(__('crm.empty.show_all'));
});

it('escapes what visitors wrote', function (): void {
    leadsInboxLead('<b>Bold</b> Visitor', 0, ['message' => '<script>alert("x")</script>']);

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertDontSee('<script>alert("x")</script>', false)
        ->assertDontSee('<b>Bold</b>', false)
        ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false);
});

it('shows cards on phones and a table from md up', function (): void {
    leadsInboxLead('Sara Ahmed');

    $html = (string) $this->get(route('leads.index'))->assertOk()->getContent();

    expect($html)->toMatch('#<ul class="[^"]*\bmd:hidden\b[^"]*"[^>]*data-leads="cards"#')
        ->toMatch('#<div class="hidden md:block" data-leads="table">#')
        ->toMatch('#<nav aria-label="'.preg_quote(__('crm.filters.statuses'), '#').'" class="[^"]*\boverflow-x-auto\b#');
});

it('writes the inbox in Arabic, right to left', function (): void {
    app()->setLocale('ar');
    leadsInboxLead('سارة أحمد', 0, ['form_type' => FormType::Consultation]);

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('leads.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('طلب استشارة')
        ->assertSee('جديد')
        ->assertSee('<span class="min-w-0 truncate font-medium text-stone-900" dir="auto">سارة أحمد</span>', false);
});

it('counts the new leads in the navigation', function (): void {
    leadsInboxLead('Nour New');
    leadsInboxLead('Omar New', 1);
    leadsInboxLead('Hala Contacted', 2, ['status' => LeadStatus::Contacted]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('<span aria-hidden="true">2</span>', false)
        ->assertSee(__('crm.new_count', ['count' => 2]));
});

it('shows no count in the navigation when nothing is new', function (): void {
    leadsInboxLead('Hala Contacted', 0, ['status' => LeadStatus::Contacted]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(__('crm.new_count', ['count' => 0]));
});

it('keeps leads inside their workspace', function (): void {
    workspaceIsolation(fn (): Lead => leadsInboxLead('Isolated Visitor'))
        ->list(route('leads.index'), fn (Lead $lead): string => 'Isolated Visitor')
        ->view(fn (Lead $lead): string => route('leads.show', $lead))
        ->update(fn (Lead $lead): string => route('leads.update', $lead), ['status' => 'won'], 'PATCH')
        ->assert();
});
