<?php

declare(strict_types=1);

namespace App\Modules\Directory\Providers;

use App\Modules\Directory\Contracts\DirectoryEnrollment;
use App\Modules\Directory\Contracts\DirectoryPages;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Directory\Services\DirectorySearch;
use App\Modules\Directory\Services\DirectoryWorkspaceExport;
use App\Modules\Directory\Services\OwnerEnrollment;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use App\Support\Privacy\IpHash;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Directory module: the public list of professionals who chose to be found (/explore).
 */
class DirectoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DirectoryEnrollment::class, OwnerEnrollment::class);
        $this->app->bind(DirectoryPages::class, DirectorySearch::class);
        $this->app->tag([DirectoryWorkspaceExport::class], WorkspaceExportSection::TAG);
    }

    /**
     * The directory card on the website page, which the Sites module draws.
     */
    public function boot(): void
    {
        RateLimiter::for('quote-requests', static fn (Request $request): Limit => Limit::perHour((int) config('directory.quotes.visitor_per_hour', 5))
            ->by('quote:'.IpHash::of($request->ip())));

        ViewFactory::composer('websites.partials.directory', static function (View $view): void {
            $website = $view->getData()['website'];
            $catalog = app(DirectoryCatalog::class);

            $view->with([
                'listing' => DirectoryListing::query()->where('website_id', $website->id)->first(),
                'directoryCategories' => $catalog->categories(),
                'directoryGovernorates' => $catalog->governorates(),
                'suggestedCategory' => $catalog->suggestedFor($website->preset_key),
            ]);
        });
    }
}
