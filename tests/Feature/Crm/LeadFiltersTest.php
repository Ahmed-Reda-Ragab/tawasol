<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['timezone' => 'Africa/Cairo'])->save();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A lead from a contact with the given name (and any contact fields), received
 * the given number of minutes ago.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $contact
 */
function leadFiltersLead(string $name, int $minutesAgo = 0, array $attributes = [], array $contact = []): Lead
{
    return Lead::factory()
        ->for(Contact::factory()->state(['name' => $name, ...$contact]))
        ->create(['created_at' => now()->subMinutes($minutesAgo), ...$attributes]);
}

it('shows the open leads by default, newest first, with every status one tap away', function (): void {
    leadFiltersLead('Nour New', 1);
    leadFiltersLead('Omar Qualified', 2, ['status' => LeadStatus::Qualified]);
    leadFiltersLead('Hala Won', 0, ['status' => LeadStatus::Won]);
    leadFiltersLead('Sami Lost', 0, ['status' => LeadStatus::Lost]);

    $html = (string) $this->get(route('leads.index'))
        ->assertOk()
        ->assertSeeInOrder(['Nour New', 'Omar Qualified'])
        ->assertDontSee('Hala Won')
        ->assertDontSee('Sami Lost')
        ->assertSeeInOrder([__('crm.filters.open'), '2', __('crm.filters.all'), '4'])
        ->getContent();

    expect($html)->toMatch('#href="'.preg_quote(e(route('leads.index')), '#').'"\s+aria-current="page"#');

    $this->get(route('leads.index', ['status' => 'all']))
        ->assertOk()
        ->assertSee('Hala Won')
        ->assertSee('Sami Lost')
        ->assertSee('Nour New');

    $this->get(route('leads.index', ['status' => 'won']))
        ->assertOk()
        ->assertSee('Hala Won')
        ->assertDontSee('Nour New');
});

it('searches by name, email and phone, in any form the number was typed', function (string $search): void {
    leadFiltersLead('Sara Ahmed', 0, [], ['email' => 'Sara.Ahmed@Example.com', 'email_normalized' => 'sara.ahmed@example.com', 'phone' => '010 1234 5678', 'phone_e164' => '+201012345678']);
    leadFiltersLead('Omar Hassan', 1, [], ['email' => 'omar@example.org', 'email_normalized' => 'omar@example.org', 'phone' => '0111 222 3333', 'phone_e164' => '+201112223333']);

    $this->get(route('leads.index', ['q' => $search]))
        ->assertOk()
        ->assertSee('Sara Ahmed')
        ->assertDontSee('Omar Hassan');
})->with([
    'part of the name, any case' => 'sara ah',
    'part of the email' => 'ahmed@example',
    'the email in capitals' => 'SARA.AHMED@EXAMPLE.COM',
    'the local number' => '01012345678',
    'the local number with spaces' => '010 1234 5678',
    'the E.164 number' => '+201012345678',
    'the last digits' => '5678',
    'Arabic-Indic digits' => '٠١٠١٢٣٤٥٦٧٨',
]);

it('finds Arabic names', function (): void {
    leadFiltersLead('سارة أحمد');
    leadFiltersLead('عمر حسن', 1);

    $this->get(route('leads.index', ['q' => 'سارة']))
        ->assertOk()
        ->assertSee('سارة أحمد')
        ->assertDontSee('عمر حسن');
});

it('treats LIKE wildcards in the search as plain text', function (): void {
    leadFiltersLead('Sara Ahmed');

    $this->get(route('leads.index', ['q' => '%']))
        ->assertOk()
        ->assertDontSee('Sara Ahmed')
        ->assertSee(__('crm.empty.filtered_title'));

    $this->get(route('leads.index', ['q' => 'S_ra']))
        ->assertOk()
        ->assertDontSee('Sara Ahmed');
});

it('never finds another workspace\'s contacts', function (): void {
    leadFiltersLead('Sara Ahmed');

    $other = Workspace::factory()->create();
    app(CurrentWorkspace::class)->runAs($other->toContext(), fn (): Lead => leadFiltersLead('Sara Outsider', 0, [], ['phone_e164' => '+201099999999']));

    $this->get(route('leads.index', ['q' => 'Sara', 'status' => 'all']))
        ->assertOk()
        ->assertSee('Sara Ahmed')
        ->assertDontSee('Sara Outsider');

    $this->get(route('leads.index', ['q' => '01099999999', 'status' => 'all']))
        ->assertOk()
        ->assertDontSee('Sara Outsider');
});

it('filters by service, tag and the day received, alone or together', function (): void {
    Carbon::setTestNow('2026-12-20 12:00:00');
    $logo = Service::factory()->create(['name' => ['en' => 'Logo design', 'ar' => 'تصميم شعار']]);
    $site = Service::factory()->create(['name' => ['en' => 'Website']]);
    $vip = Tag::factory()->create(['name' => 'VIP']);

    $taggedLogo = leadFiltersLead('Tagged Logo', 0, ['service_id' => $logo->id, 'created_at' => '2026-12-10 10:00:00']);
    $taggedLogo->tags()->attach($vip);
    leadFiltersLead('Plain Logo', 0, ['service_id' => $logo->id, 'created_at' => '2026-12-15 10:00:00']);
    $taggedContact = leadFiltersLead('Contact Tagged Site', 0, ['service_id' => $site->id, 'created_at' => '2026-12-15 10:00:00']);
    $taggedContact->contact->tags()->attach($vip);

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSee('<option value="'.$logo->id.'" >Logo design</option>', false)
        ->assertSee('<option value="'.$vip->id.'" >VIP</option>', false);

    $this->get(route('leads.index', ['service' => $logo->id]))
        ->assertSee('Tagged Logo')->assertSee('Plain Logo')->assertDontSee('Contact Tagged Site');

    $this->get(route('leads.index', ['tag' => $vip->id]))
        ->assertSee('Tagged Logo')->assertSee('Contact Tagged Site')->assertDontSee('Plain Logo');

    $this->get(route('leads.index', ['service' => $logo->id, 'tag' => $vip->id]))
        ->assertSee('Tagged Logo')->assertDontSee('Plain Logo')->assertDontSee('Contact Tagged Site');

    $this->get(route('leads.index', ['from' => '2026-12-12']))
        ->assertDontSee('Tagged Logo')->assertSee('Plain Logo')->assertSee('Contact Tagged Site');

    $this->get(route('leads.index', ['from' => '2026-12-01', 'to' => '2026-12-10', 'tag' => $vip->id]))
        ->assertSee('Tagged Logo')->assertDontSee('Contact Tagged Site');
});

it('offers paused and deleted services in the service filter', function (): void {
    $paused = Service::factory()->inactive()->create(['name' => ['en' => 'Paused service']]);
    $deleted = Service::factory()->create(['name' => ['ar' => 'خدمة محذوفة']]);
    leadFiltersLead('Paused Lead', 0, ['service_id' => $paused->id]);
    leadFiltersLead('Deleted Lead', 1, ['service_id' => $deleted->id]);
    $deleted->delete();

    $this->get(route('leads.index'))
        ->assertOk()
        ->assertSee('Paused service')
        ->assertSee('خدمة محذوفة');

    $this->get(route('leads.index', ['service' => $deleted->id]))
        ->assertSee('Deleted Lead')
        ->assertDontSee('Paused Lead');
});

it('reads the days in the owner\'s time zone', function (): void {
    leadFiltersLead('Late Evening', 0, ['created_at' => '2026-12-10 22:30:00']);

    $this->get(route('leads.index', ['from' => '2026-12-11', 'to' => '2026-12-11']))
        ->assertOk()
        ->assertSee('Late Evening');

    $this->get(route('leads.index', ['to' => '2026-12-10']))
        ->assertOk()
        ->assertDontSee('Late Evening');
});

it('counts each status within the other filters', function (): void {
    $website = Website::factory()->create(['name' => 'Clinic site']);
    leadFiltersLead('Sara One', 0, ['website_id' => $website->id]);
    leadFiltersLead('Sara Two', 1, ['website_id' => $website->id, 'status' => LeadStatus::Won]);
    leadFiltersLead('Omar Three', 2, ['website_id' => $website->id]);
    leadFiltersLead('Sara Elsewhere', 3);

    $this->get(route('leads.index', ['q' => 'Sara', 'website' => $website->id]))
        ->assertOk()
        ->assertSeeInOrder([__('crm.filters.open'), '1', __('crm.filters.all'), '2', 'New', '1', 'Contacted', '0', 'Interested', '0', 'Proposal sent', '0', 'Negotiation', '0', 'Won', '1'])
        ->assertSee('Sara One')
        ->assertDontSee('Omar Three')
        ->assertDontSee('Sara Elsewhere');
});

it('keeps every filter in the status links, the pagination and the clear link', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);

    foreach (range(1, 21) as $age) {
        leadFiltersLead(sprintf('Sara %02d', $age), $age)->tags()->attach($vip);
    }

    $filters = ['q' => 'Sara', 'tag' => $vip->id, 'from' => '2026-01-01'];

    $this->get(route('leads.index', $filters))
        ->assertOk()
        ->assertSee('href="'.e(route('leads.index', ['status' => 'won', ...$filters])).'"', false)
        ->assertSee(e(route('leads.index', [...$filters, 'page' => 2])), false)
        ->assertSee('href="'.e(route('leads.index')).'" class="font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" data-leads="clear-filters"', false)
        ->assertSee('value="Sara"', false)
        ->assertSee('<option value="'.$vip->id.'" selected>VIP</option>', false)
        ->assertSee('value="2026-01-01"', false);

    $this->get(route('leads.index', ['status' => 'all', 'q' => 'Sara']))
        ->assertSee('<input type="hidden" name="status" value="all">', false);
});

it('ignores filters that are not offered', function (array $query): void {
    leadFiltersLead('Nour New');

    $this->get(route('leads.index', $query))
        ->assertOk()
        ->assertSee('Nour New')
        ->assertDontSee('data-leads="clear-filters"', false);
})->with([
    'unknown tag' => [['tag' => '01J00000000000000000000000']],
    'unknown service' => [['service' => '01J00000000000000000000000']],
    'malformed date' => [['from' => '2026-13-45']],
    'not a date' => [['to' => 'yesterday']],
    'arrays' => [['website' => ['x'], 'q' => ['Nour']]],
]);

it('folds the filters into a panel on phones and opens it when one is set', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);
    leadFiltersLead('Nour New')->tags()->attach($vip);

    $closed = (string) $this->get(route('leads.index'))->assertOk()->getContent();
    $open = (string) $this->get(route('leads.index', ['tag' => $vip->id]))->assertOk()->getContent();

    expect($closed)->toContain('x-data="{ open: false }"')
        ->toContain('x-bind:class="{ \'max-md:hidden\': ! open }"')
        ->toContain('aria-controls="leads-filter-panel"')
        ->and($open)->toContain('x-data="{ open: true }"');
});

it('writes the filters in Arabic', function (): void {
    app()->setLocale('ar');
    leadFiltersLead('سارة أحمد');

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('leads.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('الاسم أو البريد الإلكتروني أو الهاتف')
        ->assertSee('المفتوحة');
});
