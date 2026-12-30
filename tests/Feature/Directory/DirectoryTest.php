<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Catalog\Models\Service;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * A professional with their own workspace and a published website at the address, listed in
 * the directory through the website page when $listing is given.
 *
 * @param  array<string, mixed>|null  $listing
 */
function directoryProfessional(string $slug, ?array $listing = ['category' => 'design', 'governorate' => 'cairo'], string $name = 'سارة منصور'): Website
{
    $owner = User::factory()->create(['locale' => 'en']);
    app(ProvisionsWorkspaces::class)->provisionFor($owner, $slug);
    $workspace = Workspace::query()->where('owner_id', $owner->id)->sole();

    $website = app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($slug, $name, $owner): Website {
        ProfessionalProfile::factory()->create(['name' => ['ar' => $name, 'en' => 'Name of '.$slug]]);
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
        $website = app(CreateWebsite::class)->handle($slug, app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
        $website->update(['slug' => $slug]);
        app(PublishWebsite::class)->handle($website, $owner);

        return $website;
    });

    if ($listing !== null) {
        test()->actingAs($owner)->put(route('websites.directory.update', $website->id), $listing)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('websites.show', $website->id));
        auth()->logout();
    }

    return $website;
}

function inWorkspaceOf(Website $website, Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(Workspace::query()->findOrFail($website->workspace_id)->toContext(), $callback);
}

it('shows only the websites whose owner chose to be listed', function (): void {
    directoryProfessional('listed-site');
    directoryProfessional('quiet-site', null);

    $this->get(route('explore.index'))
        ->assertOk()
        ->assertSee('listed-site')
        ->assertDontSee('quiet-site');
});

it('hides a website the moment it is not live any more', function (Closure $change): void {
    $website = directoryProfessional('gone-site');
    $this->get(route('explore.index'))->assertSee('gone-site');

    $change($website);

    $this->get(route('explore.index'))->assertOk()->assertDontSee('gone-site');
})->with([
    'unpublished' => [fn (Website $website) => inWorkspaceOf($website, fn () => app(UnpublishWebsite::class)->handle($website->fresh()))],
    'suspended' => [fn (Website $website) => app(WebsiteModeration::class)->suspend($website->id, 'Phishing', 'Write to us')],
    'deleted' => [fn (Website $website) => inWorkspaceOf($website, fn () => $website->delete())],
    'workspace waiting to be deleted' => [fn (Website $website) => Workspace::query()->whereKey($website->workspace_id)->update(['deletion_requested_at' => now()])],
]);

it('finds professionals by field, governorate, and words written with other Arabic letters', function (): void {
    directoryProfessional('sara-cairo', ['category' => 'design', 'governorate' => 'cairo'], 'أسماء فتحي');
    directoryProfessional('omar-giza', ['category' => 'development', 'governorate' => 'giza', 'works_online' => '1'], 'عمر فاروق');

    $this->get(route('explore.index', ['category' => 'design']))->assertSee('sara-cairo')->assertDontSee('omar-giza');
    $this->get('/explore/development/giza')->assertSee('omar-giza')->assertDontSee('sara-cairo');
    $this->get('/explore/development/cairo')->assertOk()->assertDontSee('omar-giza');
    $this->get('/explore?q='.urlencode('اسماء'))->assertSee('sara-cairo')->assertDontSee('omar-giza');
    $this->get('/explore?online=1')->assertSee('omar-giza')->assertDontSee('sara-cairo');
    $this->get('/explore?q=100%25')->assertOk()->assertDontSee('sara-cairo');
    $this->get('/explore/nonsense')->assertNotFound();
});

it('sends the filter form to the address of the field', function (): void {
    $this->get('/explore?category=law&governorate=giza&q=')->assertRedirect('/explore/law/giza');
    $this->get('/explore?category=unknown&governorate=&q=logo')->assertRedirect('/explore?q=logo');
});

it('keeps pages with fewer than three professionals out of search engines and the sitemap', function (): void {
    directoryProfessional('design-one');
    directoryProfessional('design-two');
    $noindex = '<meta name="robots" content="noindex';

    $this->get('/explore/design')->assertSee($noindex, false);
    $this->get('/sitemap.xml')->assertOk()->assertDontSee(url('/explore'));

    directoryProfessional('design-three', ['category' => 'design', 'governorate' => 'giza']);
    cache()->forget('sitemap');

    $this->get('/explore/design')->assertDontSee($noindex, false);
    $this->get('/explore/design/cairo')->assertSee($noindex, false);
    $this->get('/explore/design?q=logo')->assertSee($noindex, false);
    $this->get('/sitemap.xml')->assertSee('<loc>'.url('/explore/design').'</loc>', false)->assertDontSee(url('/explore/design/cairo'));
});

it('updates the card and the search when the owner changes their profile', function (): void {
    $website = directoryProfessional('changing-site');
    $this->get(route('explore.index'))->assertSee('changing-site');

    inWorkspaceOf($website, function (): void {
        $profile = ProfessionalProfile::query()->sole();
        $profile->update(['headline' => ['ar' => 'مصورة أفراح', 'en' => 'Wedding photographer']]);
        event(new ProfileUpdated($profile->workspace_id));
    });

    $this->get('/explore?q=wedding')->assertSee('changing-site');
});

it('lets the owner leave, and asks where they work', function (): void {
    $website = directoryProfessional('leaving-site');
    $owner = Workspace::query()->findOrFail($website->workspace_id)->owner;

    $this->actingAs($owner)->put(route('websites.directory.update', $website->id), ['category' => 'design'])->assertSessionHasErrors('governorate');
    $this->actingAs($owner)->put(route('websites.directory.update', $website->id), ['category' => 'spying', 'works_online' => '1'])->assertSessionHasErrors('category');
    $this->actingAs($owner)->delete(route('websites.directory.destroy', $website->id))->assertRedirect();

    expect(DirectoryListing::withoutWorkspaceScope()->count())->toBe(0);
});

it('refuses another workspace\'s website', function (): void {
    $website = directoryProfessional('private-site');
    $stranger = User::factory()->create();
    app(ProvisionsWorkspaces::class)->provisionFor($stranger, 'Stranger');

    $this->actingAs($stranger)->put(route('websites.directory.update', $website->id), ['category' => 'law', 'works_online' => '1'])->assertNotFound();
    $this->actingAs($stranger)->delete(route('websites.directory.destroy', $website->id))->assertNotFound();

    expect(DirectoryListing::withoutWorkspaceScope()->sole()->category)->toBe('design');
});

it('lets staff take a website out, which its owner cannot undo, and audits it', function (): void {
    $website = directoryProfessional('removed-site');
    $listing = DirectoryListing::withoutWorkspaceScope()->sole();
    $owner = Workspace::query()->findOrFail($website->workspace_id)->owner;
    signInAsStaff();

    $this->delete(route('admin.directory.destroy', $listing->id), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->delete(route('admin.directory.destroy', $listing->id), ['reason' => 'Fake business'])->assertRedirect(route('admin.directory.index'));
    $this->get(route('admin.directory.index'))->assertOk()->assertSee('Fake business');

    expect(AdminAuditLog::query()->sole()->only(['action', 'subject_id', 'reason']))->toBe(['action' => 'directory.removed', 'subject_id' => $website->id, 'reason' => 'Fake business']);

    $this->actingAs($owner)->put(route('websites.directory.update', $website->id), ['category' => 'design', 'works_online' => '1'])->assertSessionHas('error');
    $this->actingAs($owner)->delete(route('websites.directory.destroy', $website->id));
    $this->actingAs($owner)->get(route('websites.show', $website->id))->assertOk()->assertDontSee('Fake business');
    auth()->logout();
    $this->get(route('explore.index'))->assertDontSee('removed-site');

    signInAsStaff();
    $this->put(route('admin.directory.update', $listing->id), ['reason' => 'It was a mistake'])->assertRedirect();
    auth()->logout();
    $this->get(route('explore.index'))->assertSee('removed-site');
});

it('is for staff only in the admin area', function (): void {
    $this->actingAs(User::factory()->create())->get(route('admin.directory.index'))->assertStatus(404);
});

it('never shows demo websites in production', function (): void {
    directoryProfessional('demo-site');
    DirectoryListing::withoutWorkspaceScope()->update(['is_demo' => true]);

    $this->get(route('explore.index'))->assertSee('demo-site');
    app()->detectEnvironment(fn (): string => 'production');
    $this->get(route('explore.index'))->assertDontSee('demo-site');
});

it('escapes what owners write', function (): void {
    directoryProfessional('escaped-site', name: '<script>alert(1)</script>');

    $this->withHeader('Accept-Language', 'ar')->get(route('explore.index'))->assertDontSee('<script>alert(1)</script>', false);
});
