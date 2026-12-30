<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\Actions\UpdateWebsiteSeo;
use App\Modules\Sites\Http\Requests\UpdateWebsiteSeoRequest;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SeoDefaults;
use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * SEO settings (P1-24, plan §5.10, P2-09): per language, the title and description search
 * engines show and the image shown when the site is shared, with a search result preview
 * and a shared link preview; for the whole site, the icon (favicon), the Search Console
 * verification token and the indexing switch. A website created before P1-24 gets its
 * defaults from the profile the first time this page opens.
 */
class WebsiteSeoController extends Controller
{
    public function edit(Website $website, SeoDefaults $defaults, ProfileReader $profiles): View
    {
        Gate::authorize('update', $website);

        $defaults->backfill($website);

        return view('websites.seo', [
            'website' => $website,
            'languages' => $website->languages(),
            'seo' => $website->seo ?? [],
            'fallbacks' => $defaults->generate($website->languages(), $website->name),
            'host' => SiteAddress::display($website->slug),
            'profilePhoto' => $profiles->current($website->default_locale)?->thumbnailUrl,
            'images' => $website->libraryImages()->orderByDesc('id')->get()->map(static fn (Media $image): array => [
                'uuid' => (string) $image->uuid,
                'url' => $image->hasGeneratedConversion('thumb') ? $image->getUrl('thumb') : null,
                'name' => $image->name,
            ])->filter(static fn (array $image): bool => $image['url'] !== null)->values()->all(),
            'titleMax' => SeoDefaults::TITLE_MAX,
            'descriptionMax' => SeoDefaults::DESCRIPTION_MAX,
            'titleLimit' => SeoDefaults::TITLE_LIMIT,
            'descriptionLimit' => SeoDefaults::DESCRIPTION_LIMIT,
        ]);
    }

    public function update(UpdateWebsiteSeoRequest $request, Website $website, UpdateWebsiteSeo $update): RedirectResponse
    {
        Gate::authorize('update', $website);

        $update->handle($website, $request->settings());

        return to_route('websites.seo.edit', $website)->with('status', __('seo.saved'));
    }
}
