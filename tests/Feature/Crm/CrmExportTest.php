<?php

declare(strict_types=1);

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\CrmCsvExport;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    config(['plans.default' => 'pro']);

    $this->workspace = Workspace::factory()->create(['timezone' => 'Africa/Cairo']);
    $this->workspace->owner->forceFill(['locale' => 'en', 'timezone' => null])->save();
    $this->actingAs($this->workspace->owner);
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inCrmExportWorkspace(Closure $callback, ?Workspace $workspace = null): mixed
{
    return app(CurrentWorkspace::class)->runAs(($workspace ?? test()->workspace)->toContext(), $callback);
}

/**
 * The downloaded file's rows, after its byte order mark.
 *
 * @return list<list<string>>
 */
function crmExportRows(string $csv): array
{
    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF");

    $handle = fopen('php://memory', 'r+');
    fwrite($handle, substr($csv, 3));
    rewind($handle);
    $rows = [];

    while (($row = fgetcsv($handle, escape: '')) !== false) {
        $rows[] = $row;
    }

    return $rows;
}

it('downloads the contacts as a UTF-8 CSV with a byte order mark, and audits it', function (): void {
    inCrmExportWorkspace(function (): void {
        $website = Website::factory()->create(['name' => 'Studio Sara']);
        $nour = Contact::factory()->create([
            'name' => 'Nour Hassan', 'email' => 'nour@example.com', 'phone' => '0100 123 4567', 'phone_e164' => '+201001234567',
            'locale' => 'ar', 'source_website_id' => $website->id, 'first_seen_at' => '2026-12-20 08:30:00', 'last_activity_at' => null,
        ]);
        Lead::factory()->count(2)->for($nour)->create(['website_id' => $website->id]);
    });

    $response = $this->get(route('exports.show', 'contacts'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertDownload('contacts-'.now('Africa/Cairo')->format('Y-m-d').'.csv');

    expect(crmExportRows($response->streamedContent()))->toBe([
        ['Name', 'Email', 'Phone', 'Phone (international)', 'Language', 'Stage', 'Source', 'First website', 'First contact', 'Last activity', 'Leads'],
        ['Nour Hassan', 'nour@example.com', '0100 123 4567', "'+201001234567", 'ar', 'Lead', 'Website form', 'Studio Sara', '2026-12-20 10:30', '', '2'],
    ]);

    $audit = AdminAuditLog::query()->sole();
    expect($audit->action)->toBe('crm.contacts_exported')
        ->and($audit->actor_id)->toBe($this->workspace->owner_id)
        ->and($audit->subject_type)->toBe('workspace')
        ->and($audit->subject_id)->toBe($this->workspace->id)
        ->and($audit->meta)->toEqual(['rows' => 1]);
});

it('downloads the leads in the dashboard language, so Excel shows Arabic', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'ar'])->save();

    inCrmExportWorkspace(function (): void {
        Lead::factory()
            ->for(Contact::factory()->state(['name' => 'سارة أحمد', 'email' => 'sara@example.com', 'phone' => null]))
            ->ofType(FormType::ServiceRequest)
            ->withStatus(LeadStatus::Contacted)
            ->create(['website_id' => null, 'message' => "أحتاج إلى شعار\nلمتجري", 'created_at' => '2026-12-28 21:15:00', 'status_changed_at' => '2026-12-29 07:00:00']);
    });

    $rows = crmExportRows($this->get(route('exports.show', 'leads'))->assertOk()->streamedContent());

    expect($rows)->toBe([
        ['تاريخ الاستلام', 'الحالة', 'النموذج', 'الاسم', 'البريد الإلكتروني', 'الهاتف', 'الموقع', 'الرسالة', 'المصدر', 'تاريخ تغيير الحالة'],
        ['2026-12-28 23:15', __('crm.statuses.contacted', [], 'ar'), __('crm.form_types.service_request', [], 'ar'), 'سارة أحمد', 'sara@example.com', '', '', "أحتاج إلى شعار\nلمتجري", 'نموذج الموقع', '2026-12-29 09:00'],
    ]);
    expect(AdminAuditLog::query()->sole()->action)->toBe('crm.leads_exported');
});

it('neutralizes cells a spreadsheet would run as a formula', function (string $value, string $cell): void {
    expect(CrmCsvExport::cell($value))->toBe($cell);
})->with([
    'an equals sign' => ['=HYPERLINK("http://evil.example","Click")', '\'=HYPERLINK("http://evil.example","Click")'],
    'a plus sign' => ['+201001234567', "'+201001234567"],
    'a minus sign' => ['-2+3', "'-2+3"],
    'an at sign' => ['@SUM(A1:A2)', "'@SUM(A1:A2)"],
    'a tab' => ["\t=1+1", "'\t=1+1"],
    'a carriage return' => ["\r=1+1", "'\r=1+1"],
    'plain text' => ['Nour Hassan', 'Nour Hassan'],
    'an email' => ['nour@example.com', 'nour@example.com'],
    'empty' => ['', ''],
]);

it('neutralizes a visitor\'s formula in the downloaded file', function (): void {
    inCrmExportWorkspace(fn () => Lead::factory()->for(Contact::factory()->state(['name' => '=cmd|"/c calc"!A1']))->create(['message' => '@SUM(1+1)']));

    $rows = crmExportRows($this->get(route('exports.show', 'leads'))->streamedContent());

    expect($rows[1][3])->toBe('\'=cmd|"/c calc"!A1')
        ->and($rows[1][7])->toBe("'@SUM(1+1)");
});

it('only exports the workspace\'s own contacts and leads', function (): void {
    $other = Workspace::factory()->create();
    inCrmExportWorkspace(fn () => Lead::factory()->for(Contact::factory()->state(['name' => 'Someone Else']))->create(), $other);
    inCrmExportWorkspace(fn () => Lead::factory()->for(Contact::factory()->state(['name' => 'Our Client']))->create());

    $contacts = $this->get(route('exports.show', 'contacts'))->streamedContent();
    $leads = $this->get(route('exports.show', 'leads'))->streamedContent();

    expect($contacts)->toContain('Our Client')->not->toContain('Someone Else')
        ->and($leads)->toContain('Our Client')->not->toContain('Someone Else');
});

it('refuses the export without the crm.export plan feature, and says so on the data page', function (): void {
    config(['plans.default' => 'free']);
    inCrmExportWorkspace(fn () => Contact::factory()->create());

    $this->get(route('exports.show', 'contacts'))
        ->assertRedirect(route('settings.data'))
        ->assertSessionHas('error', __('data.exports.locked'));

    $this->get(route('settings.data'))
        ->assertOk()
        ->assertSeeText(__('data.exports.locked'))
        ->assertDontSee(route('exports.show', 'contacts'), false);

    expect(AdminAuditLog::query()->exists())->toBeFalse();
});

it('offers both downloads on the data page when the plan includes them', function (): void {
    $this->get(route('settings.data'))
        ->assertOk()
        ->assertSee('href="'.route('exports.show', 'contacts').'"', false)
        ->assertSee('href="'.route('exports.show', 'leads').'"', false);
});

it('is only for signed-in owners, and knows only contacts and leads', function (): void {
    $this->get(route('exports.show', 'contacts').'x')->assertNotFound();

    auth()->logout();

    $this->get(route('exports.show', 'contacts'))->assertRedirect(route('login'));
    $this->get(route('settings.data'))->assertRedirect(route('login'));
});
