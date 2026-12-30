<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Closure;

/**
 * Professionals with a published website, for the tests of the directory and what is built on it.
 */
final class DirectoryProfessionals
{
    /**
     * A professional with their own workspace and a published website at the address, listed in
     * the directory through the website page when $listing is given.
     *
     * @param  array<string, mixed>|null  $listing
     */
    public static function create(string $slug, ?array $listing = ['category' => 'design', 'governorate' => 'cairo'], string $name = 'سارة منصور'): Website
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

    public static function inWorkspace(Website $website, Closure $callback): mixed
    {
        return app(CurrentWorkspace::class)->runAs(Workspace::query()->findOrFail($website->workspace_id)->toContext(), $callback);
    }
}
