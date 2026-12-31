<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Models\Workspace;
use Tests\Support\DirectoryProfessionals;

it('shows only the websites whose owner chose to be listed', function (): void {
    DirectoryProfessionals::create('listed-site');
    DirectoryProfessionals::create('quiet-site', null);

    $this->get(route('explore.index'))
        ->assertOk()
        ->assertSee('listed-site')
        ->assertSee('?src=directory"', false)
        ->assertDontSee('quiet-site');
});

it('hides a website the moment it is not live any more', function (Closure $change): void {
    $website = DirectoryProfessionals::create('gone-site');
    $this->get(route('explore.index'))->assertSee('gone-site');

    $change($website);

    $this->get(route('explore.index'))->assertOk()->assertDontSee('gone-site');
})->with([
    'unpublished' => [fn (Website $website) => DirectoryProfessionals::inWorkspace($website, fn () => app(UnpublishWebsite::class)->handle($website->fresh()))],
    'suspended' => [fn (Website $website) => app(WebsiteModeration::class)->suspend($website->id, 'Phishing', 'Write to us')],
    'deleted' => [fn (Website $website) => DirectoryProfessionals::inWorkspace($website, fn () => $website->delete())],
    'workspace waiting to be deleted' => [fn (Website $website) => Workspace::query()->whereKey($website->workspace_id)->update(['deletion_requested_at' => now()])],
]);

it('finds professionals by field, governorate, and words written with other Arabic letters', function (): void {
    DirectoryProfessionals::create('sara-cairo', ['category' => 'design', 'governorate' => 'cairo'], 'أسماء فتحي');
    DirectoryProfessionals::create('omar-giza', ['category' => 'development', 'governorate' => 'giza', 'works_online' => '1'], 'عمر فاروق');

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
    DirectoryProfessionals::create('design-one');
    DirectoryProfessionals::create('design-two');
    $noindex = '<meta name="robots" content="noindex';

    $this->get('/explore/design')->assertSee($noindex, false);
    $this->get('/sitemap.xml')->assertOk()->assertDontSee(url('/explore'));

    DirectoryProfessionals::create('design-three', ['category' => 'design', 'governorate' => 'giza']);
    cache()->forget('sitemap');

    $this->get('/explore/design')->assertDontSee($noindex, false);
    $this->get('/explore/design/cairo')->assertSee($noindex, false);
    $this->get('/explore/design?q=logo')->assertSee($noindex, false);
    $this->get('/sitemap.xml')->assertSee('<loc>'.url('/explore/design').'</loc>', false)->assertDontSee(url('/explore/design/cairo'));
});

it('updates the card and the search when the owner changes their profile', function (): void {
    $website = DirectoryProfessionals::create('changing-site');
    $this->get(route('explore.index'))->assertSee('changing-site');

    DirectoryProfessionals::inWorkspace($website, function (): void {
        $profile = ProfessionalProfile::query()->sole();
        $profile->update(['headline' => ['ar' => 'مصورة أفراح', 'en' => 'Wedding photographer']]);
        event(new ProfileUpdated($profile->workspace_id));
    });

    $this->get('/explore?q=wedding')->assertSee('changing-site');
});

it('lets the owner leave, and asks where they work', function (): void {
    $website = DirectoryProfessionals::create('leaving-site');
    $owner = Workspace::query()->findOrFail($website->workspace_id)->owner;

    $this->actingAs($owner)->put(route('websites.directory.update', $website->id), ['category' => 'design'])->assertSessionHasErrors('governorate');
    $this->actingAs($owner)->put(route('websites.directory.update', $website->id), ['category' => 'spying', 'works_online' => '1'])->assertSessionHasErrors('category');
    $this->actingAs($owner)->delete(route('websites.directory.destroy', $website->id))->assertRedirect();

    expect(DirectoryListing::withoutWorkspaceScope()->count())->toBe(0);
});

it('refuses another workspace\'s website', function (): void {
    $website = DirectoryProfessionals::create('private-site');
    $stranger = User::factory()->create();
    app(ProvisionsWorkspaces::class)->provisionFor($stranger, 'Stranger');

    $this->actingAs($stranger)->put(route('websites.directory.update', $website->id), ['category' => 'law', 'works_online' => '1'])->assertNotFound();
    $this->actingAs($stranger)->delete(route('websites.directory.destroy', $website->id))->assertNotFound();

    expect(DirectoryListing::withoutWorkspaceScope()->sole()->category)->toBe('design');
});

it('lets staff take a website out, which its owner cannot undo, and audits it', function (): void {
    $website = DirectoryProfessionals::create('removed-site');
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
    DirectoryProfessionals::create('demo-site');
    DirectoryListing::withoutWorkspaceScope()->update(['is_demo' => true]);

    $this->get(route('explore.index'))->assertSee('demo-site');
    app()->detectEnvironment(fn (): string => 'production');
    $this->get(route('explore.index'))->assertDontSee('demo-site');
});

it('escapes what owners write', function (): void {
    DirectoryProfessionals::create('escaped-site', name: '<script>alert(1)</script>');

    $this->withHeader('Accept-Language', 'ar')->get(route('explore.index'))->assertDontSee('<script>alert(1)</script>', false);
});
