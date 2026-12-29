<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

/*
 * Publishing needs a confirmed email (plan §13, P1-21): PublishChecks blocks it with
 * email_unverified. PublishWebsiteTest covers the refusal; these cover what follows.
 */

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * A complete website from the Freelancer preset at the address "sara", created through the dashboard.
 */
function verifiedEmailWebsite(): Website
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function (): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => 'ar', 'preset' => 'freelancer']);

        $website = Website::query()->sole();
        $website->update(['slug' => 'sara']);

        return $website;
    });
}

it('publishes as soon as the owner confirms their email', function (): void {
    $website = verifiedEmailWebsite();
    $this->workspace->owner->forceFill(['email_verified_at' => null])->save();

    $this->post(route('websites.publication.store', $website))->assertSessionHas('error');

    $this->workspace->owner->markEmailAsVerified();

    $this->post(route('websites.publication.store', $website))->assertSessionHas('status');

    expect($website->fresh()->status)->toBe(WebsiteStatus::Published);
});

it('keeps a live website online, but will not update it, once the owner\'s email is no longer confirmed', function (): void {
    $website = verifiedEmailWebsite();
    $this->post(route('websites.publication.store', $website))->assertSessionHas('status');

    $this->workspace->owner->forceFill(['email_verified_at' => null])->save();

    $this->post(route('websites.publication.store', $website))
        ->assertRedirect(route('websites.show', $website))
        ->assertSessionHas('error', trans_choice('publishing.status.blocked', 1));

    expect($website->fresh()->status)->toBe(WebsiteStatus::Published)
        ->and(WebsiteVersion::withoutWorkspaceScope()->count())->toBe(1);
});
