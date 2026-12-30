<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Platform\Enums\AbuseReason;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
});

/**
 * "Studio Sara" from the Freelancer preset at the address "sara", in Arabic and English,
 * in the given theme, published by its owner unless $publish is false.
 */
function abuseReportsWebsite(string $theme = 'minimal', bool $publish = true): Website
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function () use ($theme, $publish): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
        $website->update(['slug' => 'sara', 'template_key' => $theme]);

        if ($publish) {
            app(PublishWebsite::class)->handle($website, test()->workspace->owner);
        }

        return $website;
    });
}

/**
 * The report form's address for the website, on the app's own host.
 */
function abuseReportsFormUrl(string $lang): string
{
    return rtrim((string) config('app.url'), '/').'/report/sara?lang='.$lang;
}

/**
 * A valid report, with any field overridden.
 *
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function abuseReportsInput(array $overrides = []): array
{
    return [
        'reason' => 'scam',
        'details' => 'It asks for bank card numbers to "verify" a booking.',
        'reporter_email' => 'Visitor@Example.com',
        ...$overrides,
    ];
}

it('ends every public page, in every theme, with a link to report it on Tawasol\'s own address', function (string $theme): void {
    abuseReportsWebsite($theme);

    $this->get(route('sites.page', ['site' => 'sara']))
        ->assertOk()
        ->assertSee('href="'.e(abuseReportsFormUrl('ar')).'"', false)
        ->assertSeeText('الإبلاغ عن هذا الموقع');

    $this->get(route('sites.page', ['site' => 'sara', 'locale' => 'en']))
        ->assertOk()
        ->assertSee('href="'.e(abuseReportsFormUrl('en')).'"', false)
        ->assertSeeText('Report this site');
})->with(['minimal', 'modern', 'executive', 'vcard', 'tech']);

it('leaves the link out of the owner\'s draft preview', function (): void {
    $website = abuseReportsWebsite(publish: false);

    $this->actingAs($this->workspace->owner)
        ->get(route('websites.preview', $website))
        ->assertOk()
        ->assertDontSee('/report/sara');
});

it('opens the report form in the website\'s language', function (string $lang, string $title): void {
    abuseReportsWebsite();

    $this->get(route('abuse-reports.create', ['site' => 'sara', 'lang' => $lang]))
        ->assertRedirect(route('abuse-reports.create', ['site' => 'sara']))
        ->assertSessionHas(SetLocale::SESSION_KEY, $lang);

    $this->get(route('abuse-reports.create', ['site' => 'sara']))
        ->assertOk()
        ->assertSee('<html lang="'.$lang.'"', false)
        ->assertSeeText($title)
        ->assertSeeText(SiteAddress::display('sara'));
})->with([
    'Arabic' => ['ar', 'الإبلاغ عن هذا الموقع'],
    'English' => ['en', 'Report this website'],
]);

it('has no form for an address without a website', function (Closure $arrange, string $site): void {
    $arrange();

    $this->get(route('abuse-reports.create', ['site' => $site]))->assertNotFound();
    $this->post(route('abuse-reports.store', ['site' => $site]), abuseReportsInput())->assertNotFound();

    expect(AbuseReport::query()->exists())->toBeFalse();
})->with([
    'an unknown address' => [fn (): null => null, 'nobody'],
    'a deleted website' => [fn (): mixed => app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): ?bool => abuseReportsWebsite()->delete()), 'sara'],
]);

it('takes a report about any website at the address, published or not', function (): void {
    $website = abuseReportsWebsite(publish: false);

    $this->post(route('abuse-reports.store', ['site' => 'sara']), abuseReportsInput())->assertRedirect();

    expect(AbuseReport::query()->sole()->website_id)->toBe($website->id);
});

it('stores a report for staff, keeping the visitor\'s IP only as a hash', function (): void {
    $website = abuseReportsWebsite();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->post(route('abuse-reports.store', ['site' => 'sara']), abuseReportsInput())
        ->assertRedirect(route('abuse-reports.create', ['site' => 'sara']));

    $report = AbuseReport::query()->sole();

    expect($report->only(['website_id', 'website_slug', 'reason', 'details', 'reporter_email', 'status']))->toBe([
        'website_id' => $website->id,
        'website_slug' => 'sara',
        'reason' => AbuseReason::Scam,
        'details' => 'It asks for bank card numbers to "verify" a booking.',
        'reporter_email' => 'visitor@example.com',
        'status' => AbuseReportStatus::Open,
    ])
        ->and($report->ip_hash)->toBe(hash_hmac('sha256', '203.0.113.7', (string) config('app.key')))
        ->and(json_encode($report->getAttributes()))->not->toContain('203.0.113.7');

    $this->get(route('abuse-reports.create', ['site' => 'sara']))
        ->assertSeeText(__('abuse.sent.title'))
        ->assertDontSee('name="reason"', false);
});

it('needs a known reason, details for "something else" and a valid email', function (array $input, string $field): void {
    abuseReportsWebsite();

    $this->from(route('abuse-reports.create', ['site' => 'sara']))
        ->post(route('abuse-reports.store', ['site' => 'sara']), $input)
        ->assertRedirect(route('abuse-reports.create', ['site' => 'sara']))
        ->assertSessionHasErrors($field);

    expect(AbuseReport::query()->exists())->toBeFalse();
})->with([
    'no reason' => [abuseReportsInput(['reason' => '']), 'reason'],
    'an unknown reason' => [abuseReportsInput(['reason' => 'boring']), 'reason'],
    'something else without details' => [abuseReportsInput(['reason' => 'other', 'details' => '']), 'details'],
    'an email that is not one' => [abuseReportsInput(['reporter_email' => 'not-an-email']), 'reporter_email'],
]);

it('needs neither details nor an email for a listed reason', function (): void {
    abuseReportsWebsite();

    $this->post(route('abuse-reports.store', ['site' => 'sara']), ['reason' => 'impersonation'])->assertSessionHasNoErrors();

    expect(AbuseReport::query()->sole()->only(['reason', 'details', 'reporter_email']))->toBe(['reason' => AbuseReason::Impersonation, 'details' => null, 'reporter_email' => null]);
});

it('thanks a bot that fills the hidden field, and stores nothing', function (): void {
    abuseReportsWebsite();

    $this->post(route('abuse-reports.store', ['site' => 'sara']), abuseReportsInput(['company_website' => 'https://spam.example']))
        ->assertRedirect(route('abuse-reports.create', ['site' => 'sara']))
        ->assertSessionHas('abuse_report_sent', 'sara');

    expect(AbuseReport::query()->exists())->toBeFalse();
});

it('takes five reports an hour from one visitor', function (): void {
    abuseReportsWebsite();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('abuse-reports.store', ['site' => 'sara']), abuseReportsInput())->assertRedirect();
    }

    $this->post(route('abuse-reports.store', ['site' => 'sara']), abuseReportsInput())->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])->post(route('abuse-reports.store', ['site' => 'sara']), abuseReportsInput())->assertRedirect();

    expect(AbuseReport::query()->count())->toBe(6);
});

it('shows staff the open reports first, newest first, and filters by status', function (): void {
    $website = abuseReportsWebsite(publish: false);
    AbuseReport::factory()->forWebsite($website)->create(['details' => 'Older open report.', 'created_at' => now()->subDay()]);
    AbuseReport::factory()->forWebsite($website)->create(['details' => 'Newer open report.', 'reporter_email' => 'visitor@example.com']);
    AbuseReport::factory()->forWebsite($website)->withStatus(AbuseReportStatus::Reviewed)->create(['details' => 'A reviewed report.']);
    signInAsStaff();

    $this->get(route('admin.abuse-reports.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Open', '2', 'Reviewed', '1', 'Actioned', '0', 'All', '3'])
        ->assertSeeTextInOrder(['Newer open report.', 'visitor@example.com', 'Older open report.'])
        ->assertDontSeeText('A reviewed report.')
        ->assertSee(route('admin.websites.show', $website->id).'#suspension', false);

    $this->get(route('admin.abuse-reports.index', ['status' => 'reviewed']))
        ->assertSeeText('A reviewed report.')
        ->assertDontSeeText('Newer open report.');

    $this->get(route('admin.abuse-reports.index', ['status' => 'all']))
        ->assertSeeText(['A reviewed report.', 'Newer open report.', 'Older open report.']);
});

it('says so when the queue is empty', function (): void {
    signInAsStaff();

    $this->get(route('admin.abuse-reports.index'))->assertOk()->assertSeeText('No reports here');
});

it('lets staff change a report\'s status, and audits it', function (): void {
    $report = AbuseReport::factory()->create();
    $staff = signInAsStaff();

    $this->from(route('admin.abuse-reports.index'))
        ->patch(route('admin.abuse-reports.update', $report), ['status' => 'reviewed'])
        ->assertRedirect(route('admin.abuse-reports.index'))
        ->assertSessionHas('status', __('admin.abuse_reports.updated'));
    $this->patch(route('admin.abuse-reports.update', $report), ['status' => 'reviewed']);

    $entry = AdminAuditLog::query()->sole();

    expect($report->fresh()->only(['status', 'reviewed_by']))->toBe(['status' => AbuseReportStatus::Reviewed, 'reviewed_by' => $staff->id])
        ->and($report->fresh()->reviewed_at)->not->toBeNull()
        ->and($entry->only(['actor_id', 'action', 'subject_type', 'subject_id']))->toBe([
            'actor_id' => $staff->id,
            'action' => 'abuse_report.status_changed',
            'subject_type' => 'abuse_report',
            'subject_id' => $report->id,
        ])
        ->and($entry->meta)->toEqual(['from' => 'open', 'to' => 'reviewed', 'website_id' => null]);
});

it('refuses a status that does not exist', function (): void {
    $report = AbuseReport::factory()->create();
    signInAsStaff();

    $this->patch(route('admin.abuse-reports.update', $report), ['status' => 'deleted'])->assertSessionHasErrors('status');

    expect($report->fresh()->status)->toBe(AbuseReportStatus::Open)
        ->and(AdminAuditLog::query()->exists())->toBeFalse();
});
