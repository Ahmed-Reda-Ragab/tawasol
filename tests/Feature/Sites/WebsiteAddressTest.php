<?php

declare(strict_types=1);

use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create();
    $this->actingAs($this->workspace->owner);
    $this->website = addressedWebsite($this->workspace, 'site-a1b2c3d4');
});

/**
 * A website with the given address in the given workspace.
 */
function addressedWebsite(Workspace $workspace, string $slug): Website
{
    return app(CurrentWorkspace::class)->runAs(
        $workspace->toContext(),
        fn (): Website => Website::factory()->create(['slug' => $slug]),
    );
}

it('saves the address with the name, in lowercase', function (string $given, string $saved): void {
    $this->put(route('websites.update', $this->website), ['name' => 'Studio Sara', 'slug' => $given])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('websites.show', $this->website));

    expect($this->website->fresh()->slug)->toBe($saved);
})->with([
    'letters' => ['sara', 'sara'],
    'with digits and a hyphen' => ['sara-2027', 'sara-2027'],
    'capitals and spaces around' => ['  Sara-Studio ', 'sara-studio'],
    'the shortest' => ['abc', 'abc'],
    'the longest' => [str_repeat('a', 40), str_repeat('a', 40)],
]);

it('refuses an address visitors could not type', function (string $slug): void {
    $this->put(route('websites.update', $this->website), ['name' => 'Studio Sara', 'slug' => $slug])
        ->assertSessionHasErrors(['slug' => __('publishing.validation.slug_format')]);

    expect($this->website->fresh()->slug)->toBe('site-a1b2c3d4');
})->with([
    'too short' => ['ab'],
    'too long' => [str_repeat('a', 41)],
    'a leading hyphen' => ['-sara'],
    'a trailing hyphen' => ['sara-'],
    'two hyphens in a row' => ['sara--studio'],
    'an underscore' => ['sara_studio'],
    'a dot' => ['sara.studio'],
    'a space inside' => ['sara studio'],
    'Arabic letters' => ['سارة'],
]);

it('refuses a reserved address', function (string $slug): void {
    $this->put(route('websites.update', $this->website), ['name' => 'Studio Sara', 'slug' => $slug])
        ->assertSessionHasErrors(['slug' => __('publishing.validation.slug_reserved')]);

    expect($this->website->fresh()->slug)->toBe('site-a1b2c3d4');
})->with(['www', 'admin', 'api', 'tawasol', 'Dashboard']);

it('refuses an address another website has, in any workspace, even deleted', function (bool $deleted): void {
    $other = addressedWebsite(Workspace::factory()->create(), 'sara');

    if ($deleted) {
        $other->delete();
    }

    $this->put(route('websites.update', $this->website), ['name' => 'Studio Sara', 'slug' => 'sara'])
        ->assertSessionHasErrors(['slug' => __('publishing.validation.slug_taken')]);

    expect($this->website->fresh()->slug)->toBe('site-a1b2c3d4');
})->with(['in use' => false, 'deleted' => true]);

it('keeps the address when only the name changes', function (): void {
    $this->put(route('websites.update', $this->website), ['name' => 'Renamed', 'slug' => 'site-a1b2c3d4'])->assertSessionHasNoErrors();
    $this->put(route('websites.update', $this->website), ['name' => 'Renamed again'])->assertSessionHasNoErrors();

    expect($this->website->fresh())
        ->name->toBe('Renamed again')
        ->slug->toBe('site-a1b2c3d4');
});

it('shows the address field with the host on the website page', function (): void {
    $this->get(route('websites.show', $this->website))
        ->assertOk()
        ->assertSee('name="slug"', false)
        ->assertSee('value="site-a1b2c3d4"', false)
        ->assertSeeText(SiteAddress::display('site-a1b2c3d4'));
});

it('shows an address and finds its slug in both kinds of address', function (string $mode, string $shown, string $link, string $elsewhere): void {
    config(['sites.address' => $mode, 'app.url' => 'https://tawasol.test', 'sites.domain' => 'sites.test']);

    expect(SiteAddress::display('sara'))->toBe($shown)
        ->and(SiteAddress::slugIn($shown))->toBe('sara')
        ->and(SiteAddress::slugIn($link))->toBe('sara')
        ->and(SiteAddress::slugIn($elsewhere))->toBeNull()
        ->and(SiteAddress::slugIn('Studio Sara'))->toBeNull();
})->with([
    'under the app' => ['path', 'tawasol.test/website/sara', 'https://tawasol.test/website/sara/en', 'https://tawasol.test/pricing'],
    'on a subdomain' => ['subdomain', 'sara.sites.test', 'https://sara.sites.test/en', 'https://sara.example.com'],
]);
