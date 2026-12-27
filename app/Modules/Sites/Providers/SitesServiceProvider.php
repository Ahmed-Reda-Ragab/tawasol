<?php

declare(strict_types=1);

namespace App\Modules\Sites\Providers;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Sites module: websites, pages, sections, presets, themes and rendering (plan §5).
 */
class SitesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'website' => Website::class,
            'website_page' => WebsitePage::class,
            'page_section' => PageSection::class,
        ]);
    }
}
