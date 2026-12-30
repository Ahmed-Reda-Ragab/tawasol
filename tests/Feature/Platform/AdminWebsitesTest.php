<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Str;

/**
 * A website in its own workspace (or the given one), made inside that workspace.
 *
 * @param  array<string, mixed>  $attributes
 */
function adminWebsitesMake(array $attributes = [], ?Workspace $workspace = null): Website
{
    $workspace ??= Workspace::factory()->create();

    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): Website => Website::factory()->create($attributes));
}

/**
 * Records a failed queued job the way the queue worker does.
 */
function adminWebsitesFailJob(): void
{
    app('queue.failer')->log('database', 'default', json_encode(['uuid' => (string) Str::uuid(), 'displayName' => 'SendDelivery']), new RuntimeException('Connection refused'));
}

it('keeps the website and report screens from everyone but staff', function (string $method, Closure $uri): void {
    $website = adminWebsitesMake();
    $report = AbuseReport::factory()->forWebsite($website)->create();
    $data = ['reason' => 'Phishing page reported twice', 'status' => 'reviewed'];

    $this->call($method, $uri($website, $report), $data)->assertRedirect(route('login'));

    $this->actingAs(Workspace::query()->findOrFail($website->workspace_id)->owner)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->call($method, $uri($website, $report), $data)
        ->assertNotFound();

    expect(Website::withoutWorkspaceScope()->findOrFail($website->id)->status)->toBe(WebsiteStatus::Draft)
        ->and($report->fresh()->status)->toBe(AbuseReportStatus::Open)
        ->and(AdminAuditLog::query()->exists())->toBeFalse();
})->with([
    'websites list' => ['GET', fn (): string => route('admin.websites.index')],
    'website page' => ['GET', fn (Website $website): string => route('admin.websites.show', $website->id)],
    'suspend' => ['POST', fn (Website $website): string => route('admin.websites.suspension.store', $website->id)],
    'lift a suspension' => ['DELETE', fn (Website $website): string => route('admin.websites.suspension.destroy', $website->id)],
    'reports list' => ['GET', fn (): string => route('admin.abuse-reports.index')],
    'report status' => ['PATCH', fn (Website $website, AbuseReport $report): string => route('admin.abuse-reports.update', $report)],
]);

it('lists every website across workspaces, newest first, with its address and status', function (): void {
    adminWebsitesMake(['name' => 'Older Studio', 'slug' => 'older', 'created_at' => now()->subDay()]);
    adminWebsitesMake(['name' => 'Newer Clinic', 'slug' => 'newer'])->forceFill(['status' => WebsiteStatus::Suspended])->save();
    signInAsStaff();

    $this->get(route('admin.websites.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Newer Clinic', SiteAddress::display('newer'), 'Suspended', 'Older Studio', SiteAddress::display('older'), 'Draft']);
});

it('finds websites by name, by address or by a link to them', function (Closure $term): void {
    adminWebsitesMake(['name' => 'Studio Sara', 'slug' => 'sara']);
    adminWebsitesMake(['name' => 'Karim Law Office', 'slug' => 'karim-law']);
    signInAsStaff();

    $this->get(route('admin.websites.index', ['q' => $term()]))
        ->assertOk()
        ->assertSeeText('Studio Sara')
        ->assertDontSeeText('Karim Law Office');
})->with([
    'part of the name' => [fn (): string => 'studio'],
    'the address' => [fn (): string => 'sara'],
    'the host' => [fn (): string => SiteAddress::display('sara')],
    'a link to a page' => [fn (): string => route('sites.page', ['site' => 'sara', 'locale' => 'en'])],
]);

it('filters websites by status and keeps the search', function (): void {
    adminWebsitesMake(['name' => 'Live Studio'])->forceFill(['status' => WebsiteStatus::Suspended])->save();
    adminWebsitesMake(['name' => 'Draft Studio']);
    signInAsStaff();

    $this->get(route('admin.websites.index', ['status' => 'suspended', 'q' => 'studio']))
        ->assertOk()
        ->assertSeeText('Live Studio')
        ->assertDontSeeText('Draft Studio');

    $this->get(route('admin.websites.index', ['status' => 'unknown']))
        ->assertSeeText('Live Studio')
        ->assertSeeText('Draft Studio');
});

it('keeps websites their owners deleted in the list, marked as such', function (): void {
    adminWebsitesMake(['name' => 'Closed Studio'])->delete();
    signInAsStaff();

    $this->get(route('admin.websites.index'))->assertSeeTextInOrder(['Closed Studio', 'Deleted by its owner']);
});

it('says so when nothing matches', function (): void {
    signInAsStaff();

    $this->get(route('admin.websites.index', ['q' => 'nobody-like-this']))->assertSeeText('No results');
});

it('shows a website with its workspace, owner, reports and history', function (): void {
    $workspace = Workspace::factory()
        ->for(User::factory()->state(['name' => 'Sara Mansour', 'email' => 'sara@example.com']), 'owner')
        ->create(['name' => 'Sara Workspace']);
    $website = adminWebsitesMake(['name' => 'Studio Sara', 'slug' => 'sara', 'locales' => ['ar', 'en']], $workspace);
    AbuseReport::factory()->forWebsite($website)->create(['details' => 'It asks for bank card numbers.']);
    AbuseReport::factory()->create(['details' => 'Another website entirely.']);
    $staff = signInAsStaff();
    AdminAuditLog::factory()->for($staff, 'actor')->create(['subject_id' => $website->id, 'reason' => 'Checked by phone, a real studio.', 'action' => 'website.unsuspended']);

    $this->get(route('admin.websites.show', $website->id))
        ->assertOk()
        ->assertSeeText(['Studio Sara', SiteAddress::display('sara'), 'Draft', 'Sara Workspace', 'Sara Mansour', 'sara@example.com', 'Never published'])
        ->assertSeeText('It asks for bank card numbers.')
        ->assertDontSeeText('Another website entirely.')
        ->assertSeeTextInOrder(['History', 'Suspension lifted', $staff->name, 'Checked by phone, a real studio.'])
        ->assertSee(route('admin.websites.suspension.store', $website->id), false);
});

it('answers 404 for a website that does not exist', function (): void {
    signInAsStaff();

    $this->get(route('admin.websites.show', (string) Str::ulid()))->assertNotFound();
});

it('shows staff the failed jobs and the alerts that failed in the last week', function (): void {
    adminWebsitesFailJob();
    adminWebsitesFailJob();
    adminWebsitesFailJob();

    $workspace = Workspace::factory()->create();
    app(CurrentWorkspace::class)->runAs($workspace->toContext(), function (): void {
        NotificationDelivery::factory()->failed()->create(['updated_at' => now()->subDays(8)]);
        NotificationDelivery::factory()->failed()->count(2)->create();
        NotificationDelivery::factory()->create();
    });
    signInAsStaff();

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeTextInOrder(['Health', 'Failed jobs', '3', 'Failed alerts', '2', 'last 7 days']);
});

it('shows staff what waits for moderation, with links to it', function (): void {
    $website = adminWebsitesMake();
    $website->forceFill(['status' => WebsiteStatus::Suspended])->save();
    AbuseReport::factory()->count(2)->create();
    AbuseReport::factory()->withStatus(AbuseReportStatus::Reviewed)->create();
    signInAsStaff();

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeTextInOrder(['Moderation', 'Open abuse reports', '2', 'Suspended websites', '1'])
        ->assertSee(route('admin.abuse-reports.index'), false)
        ->assertSee(e(route('admin.websites.index', ['status' => 'suspended'])), false);
});

it('counts open reports in the admin navigation', function (): void {
    AbuseReport::factory()->count(3)->create();
    signInAsStaff();

    $this->get(route('admin.users.index'))->assertSeeText('3 open reports');
});
