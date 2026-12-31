<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use Database\Seeders\DemoDirectorySeeder;
use Tests\Support\DirectoryProfessionals;

/**
 * A published website that belongs to a demo account and is not in the directory yet.
 */
function unlistedDemoWebsite(string $slug): Website
{
    $website = DirectoryProfessionals::create($slug, listing: null);
    $owner = Workspace::query()->whereKey($website->workspace_id)->value('owner_id');
    User::query()->whereKey($owner)->update(['email' => $slug.'@tawasol.test']);

    return $website;
}

it('puts the published websites of demo accounts in the directory, once', function (): void {
    $demo = unlistedDemoWebsite('laila');
    DirectoryProfessionals::create('real', listing: null);

    $this->seed(DemoDirectorySeeder::class);
    $this->seed(DemoDirectorySeeder::class);

    $listing = DirectoryListing::withoutWorkspaceScope()->sole();
    expect($listing->website_id)->toBe($demo->id)
        ->and($listing->is_demo)->toBeTrue();

    $this->get(route('explore.index'))->assertOk()->assertSee('Name of laila')->assertDontSee('Name of real');
});

it('leaves a demo website that staff removed from the directory out of it', function (): void {
    unlistedDemoWebsite('laila');
    $this->seed(DemoDirectorySeeder::class);
    DirectoryListing::withoutWorkspaceScope()->update(['removed_at' => now()]);

    $this->seed(DemoDirectorySeeder::class);

    expect(DirectoryListing::withoutWorkspaceScope()->sole()->removed_at)->not->toBeNull();
});

it('adds nothing in production', function (): void {
    unlistedDemoWebsite('laila');
    app()->detectEnvironment(fn (): string => 'production');

    app(DemoDirectorySeeder::class)->setContainer(app())->__invoke();

    expect(DirectoryListing::withoutWorkspaceScope()->count())->toBe(0);
});
