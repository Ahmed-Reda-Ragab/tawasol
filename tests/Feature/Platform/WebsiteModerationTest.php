<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->home = route('sites.page', ['site' => 'sara']);
    $this->english = route('sites.page', ['site' => 'sara', 'locale' => 'en']);
});

/**
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inModerationWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * "Studio Sara" from the Freelancer preset at the address "sara", in Arabic and English,
 * published by its owner unless $publish is false.
 */
function moderationWebsite(bool $publish = true): Website
{
    return inModerationWorkspace(function () use ($publish): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
        $website->update(['slug' => 'sara']);

        if ($publish) {
            app(PublishWebsite::class)->handle($website, test()->workspace->owner);
        }

        return $website;
    });
}

/**
 * Staff suspend the website through the admin area.
 */
function moderationSuspend(Website $website, string $reason = 'Phishing: asks visitors for bank card numbers.'): void
{
    test()->post(route('admin.websites.suspension.store', $website->id), ['reason' => $reason, 'owner_message' => 'Your contact page asks for bank details. Remove it and write to us.'])
        ->assertRedirect(route('admin.websites.show', $website->id));
}

it('suspends a website with the reason staff give, and audits it', function (): void {
    $website = moderationWebsite();
    $staff = signInAsStaff();

    moderationSuspend($website);

    $suspended = $website->fresh();
    $entry = AdminAuditLog::query()->sole();

    expect($suspended->status)->toBe(WebsiteStatus::Suspended)
        ->and($suspended->suspended_reason)->toBe('Phishing: asks visitors for bank card numbers.')
        ->and($suspended->suspended_at)->not->toBeNull()
        ->and($suspended->status_before_suspension)->toBe(WebsiteStatus::Published)
        ->and($entry->only(['actor_id', 'action', 'subject_type', 'subject_id', 'reason']))->toBe([
            'actor_id' => $staff->id,
            'action' => 'website.suspended',
            'subject_type' => 'website',
            'subject_id' => $website->id,
            'reason' => 'Phishing: asks visitors for bank card numbers.',
        ])
        ->and($entry->meta)->toEqual(['previous_status' => 'published', 'reports_actioned' => 0, 'owner_message' => 'Your contact page asks for bank details. Remove it and write to us.']);

    $this->get(route('admin.websites.show', $website->id))
        ->assertSessionHasNoErrors()
        ->assertSeeText(['Suspended', 'Phishing: asks visitors for bank card numbers.', 'Lift the suspension']);
});

it('needs a reason to suspend a website or to lift its suspension', function (string $method, string $routeName, string $reason): void {
    $website = moderationWebsite();
    signInAsStaff();

    if ($routeName === 'admin.websites.suspension.destroy') {
        moderationSuspend($website);
    }

    $before = $website->fresh()->status;
    $audits = AdminAuditLog::query()->count();

    $this->from(route('admin.websites.show', $website->id))
        ->call($method, route($routeName, $website->id), ['reason' => $reason])
        ->assertRedirect(route('admin.websites.show', $website->id))
        ->assertSessionHasErrors('reason');

    expect($website->fresh()->status)->toBe($before)
        ->and(AdminAuditLog::query()->count())->toBe($audits);
})->with([
    'suspend' => ['POST', 'admin.websites.suspension.store'],
    'lift' => ['DELETE', 'admin.websites.suspension.destroy'],
])->with(['empty' => [''], 'too short' => ['spam']]);

it('shows visitors a neutral page in the website\'s language instead of the cached page', function (): void {
    $website = moderationWebsite();
    $suspend = route('admin.websites.suspension.store', $website->id);
    $this->get($this->home)->assertOk()->assertSee('سارة منصور');

    signInAsStaff();
    $this->post($suspend, ['reason' => 'Phishing: asks visitors for bank card numbers.', 'owner_message' => 'Your contact page asks for bank details.'])->assertRedirect();

    $this->get($this->home)
        ->assertStatus(410)
        ->assertSee('<html lang="ar"', false)
        ->assertSeeText(__('site.status.unavailable.title', [], 'ar'))
        ->assertDontSee('سارة منصور')
        ->assertDontSee('Phishing')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->get($this->english)
        ->assertStatus(410)
        ->assertSee('<html lang="en"', false)
        ->assertSeeText('This website is unavailable')
        ->assertDontSee('Sara Mansour');
});

it('lifts a suspension: the website gets back the status it had, and the audit says why', function (Closure $arrange, WebsiteStatus $expected, int $homeStatus): void {
    $website = $arrange();
    $staff = signInAsStaff();
    moderationSuspend($website);

    $this->delete(route('admin.websites.suspension.destroy', $website->id), ['reason' => 'The owner proved who they are.'])
        ->assertRedirect(route('admin.websites.show', $website->id))
        ->assertSessionHas('status');

    $lifted = $website->fresh();
    $entry = AdminAuditLog::query()->where('action', 'website.unsuspended')->sole();

    expect($lifted->status)->toBe($expected)
        ->and($lifted->only(['suspended_reason', 'suspended_message', 'suspended_at', 'status_before_suspension']))->toBe(['suspended_reason' => null, 'suspended_message' => null, 'suspended_at' => null, 'status_before_suspension' => null])
        ->and($entry->only(['actor_id', 'subject_id', 'reason']))->toBe(['actor_id' => $staff->id, 'subject_id' => $website->id, 'reason' => 'The owner proved who they are.'])
        ->and($entry->meta)->toEqual(['restored_status' => $expected->value]);

    $this->get($this->home)->assertStatus($homeStatus);
})->with([
    'a live website is online again' => [fn (): Website => moderationWebsite(), WebsiteStatus::Published, 200],
    'an unpublished website stays offline' => [fn (): Website => inModerationWorkspace(function (): Website {
        $website = moderationWebsite();
        app(UnpublishWebsite::class)->handle($website);

        return $website;
    }), WebsiteStatus::Unpublished, 404],
    'a draft stays a draft' => [fn (): Website => moderationWebsite(publish: false), WebsiteStatus::Draft, 404],
]);

it('says so when there is no suspension to lift', function (): void {
    $website = moderationWebsite();
    signInAsStaff();

    $this->delete(route('admin.websites.suspension.destroy', $website->id), ['reason' => 'Lifting by mistake.'])
        ->assertSessionHas('error', __('admin.websites.not_suspended'));

    expect($website->fresh()->status)->toBe(WebsiteStatus::Published)
        ->and(AdminAuditLog::query()->exists())->toBeFalse();
});

it('does not suspend a website its owner deleted', function (): void {
    $website = moderationWebsite(publish: false);
    inModerationWorkspace(fn (): ?bool => $website->delete());
    signInAsStaff();

    $this->post(route('admin.websites.suspension.store', $website->id), ['reason' => 'Reported for phishing.', 'owner_message' => 'Your page was reported.'])
        ->assertSessionHas('error', __('admin.websites.deleted_notice'));

    expect(Website::withoutWorkspaceScope()->withTrashed()->findOrFail($website->id)->status)->toBe(WebsiteStatus::Draft)
        ->and(AdminAuditLog::query()->exists())->toBeFalse();
});

it('keeps the owner from publishing or unpublishing while it is suspended', function (): void {
    $website = moderationWebsite();
    signInAsStaff();
    moderationSuspend($website);

    $this->actingAs($this->workspace->owner);

    $this->post(route('websites.publication.store', $website))
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('error', __('publishing.status.suspended'));
    $this->delete(route('websites.publication.destroy', $website));

    expect($website->fresh()->status)->toBe(WebsiteStatus::Suspended)
        ->and(WebsiteVersion::withoutWorkspaceScope()->count())->toBe(1);
});

it('tells the owner on every dashboard page, and nobody else', function (): void {
    $website = moderationWebsite();
    signInAsStaff();
    moderationSuspend($website);
    $message = __('websites.suspended_banner.message', ['name' => 'Studio Sara'], 'en');

    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->workspace->owner);

    $this->get(route('dashboard'))->assertOk()->assertSeeText($message)->assertSee(route('websites.show', $website), false);
    $this->get(route('services.index'))->assertOk()->assertSeeText($message);

    $this->actingAs(Workspace::factory()->create()->owner)->get(route('dashboard'))->assertOk()->assertDontSeeText('Studio Sara');
});

it('gives the owner the message staff wrote and the support address, never the internal reason', function (): void {
    config(['platform.support_email' => 'support@tawasol.test']);
    $website = moderationWebsite();
    signInAsStaff();
    moderationSuspend($website);
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->workspace->owner);

    foreach ([route('dashboard'), route('websites.show', $website)] as $page) {
        $this->get($page)
            ->assertOk()
            ->assertSeeText('Reason: Your contact page asks for bank details. Remove it and write to us.')
            ->assertSeeText('support@tawasol.test')
            ->assertDontSeeText('Phishing');
    }
});

it('needs a message for the owner to suspend a website', function (): void {
    $website = moderationWebsite();
    signInAsStaff();

    $this->post(route('admin.websites.suspension.store', $website->id), ['reason' => 'Reported for phishing.'])
        ->assertSessionHasErrors('owner_message');

    expect($website->fresh()->status)->toBe(WebsiteStatus::Published);
});

it('stops telling the owner once the suspension is lifted', function (): void {
    $website = moderationWebsite();
    signInAsStaff();
    moderationSuspend($website);
    $this->delete(route('admin.websites.suspension.destroy', $website->id), ['reason' => 'A mistake, sorry.']);
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();

    $this->actingAs($this->workspace->owner)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSeeText(__('websites.suspended_banner.message', ['name' => 'Studio Sara'], 'en'))
        ->assertDontSee('href="'.route('websites.show', $website).'" class="font-medium underline', false);
});

it('counts the website\'s open reports as actioned when it is suspended', function (): void {
    $website = moderationWebsite();
    $open = AbuseReport::factory()->forWebsite($website)->create();
    $reviewed = AbuseReport::factory()->forWebsite($website)->withStatus(AbuseReportStatus::Reviewed)->create();
    $elsewhere = AbuseReport::factory()->create();
    $staff = signInAsStaff();

    moderationSuspend($website);

    expect($open->fresh()->only(['status', 'reviewed_by']))->toBe(['status' => AbuseReportStatus::Actioned, 'reviewed_by' => $staff->id])
        ->and($reviewed->fresh()->status)->toBe(AbuseReportStatus::Actioned)
        ->and($elsewhere->fresh()->status)->toBe(AbuseReportStatus::Open)
        ->and(AdminAuditLog::query()->sole()->meta)->toMatchArray(['previous_status' => 'published', 'reports_actioned' => 2]);
});

it('replaces only the reason when a suspended website is suspended again', function (): void {
    $website = moderationWebsite();
    signInAsStaff();
    moderationSuspend($website, 'First reason given.');
    $since = $website->fresh()->suspended_at;

    $this->travel(1)->hour();
    moderationSuspend($website, 'A clearer reason.');

    expect($website->fresh()->only(['suspended_reason', 'status_before_suspension']))->toBe(['suspended_reason' => 'A clearer reason.', 'status_before_suspension' => WebsiteStatus::Published])
        ->and($website->fresh()->suspended_at->equalTo($since))->toBeTrue()
        ->and(AdminAuditLog::query()->count())->toBe(2);
});
