<?php

declare(strict_types=1);

namespace App\Modules\Sites\Providers;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Sites module: websites, pages, sections, presets, themes and rendering (plan §5).
 */
class SitesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SectionRegistry::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'website' => Website::class,
            'website_page' => WebsitePage::class,
            'page_section' => PageSection::class,
        ]);
    }
}
