<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Exceptions\PublishedWebsiteLimitReached;
use App\Modules\Sites\Exceptions\WebsiteNotPublishable;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Publishing (P1-09): store puts the draft online as a new version (or updates the live
 * site), destroy takes the website offline. Both go back to the page they came from,
 * the website page or the editor. When the checks block a publish, the website page
 * lists the problems; when the plan's published websites are all used, it shows the
 * upgrade prompt (P4-04).
 */
class WebsitePublicationController extends Controller
{
    public function store(Request $request, Website $website, PublishWebsite $publish): RedirectResponse
    {
        Gate::authorize('update', $website);

        $wasLive = $website->isLive();

        /** @var User $publisher */
        $publisher = $request->user();

        try {
            $version = $publish->handle($website, $publisher);
        } catch (WebsiteNotPublishable $exception) {
            $message = $exception->report === null
                ? __('publishing.status.suspended')
                : trans_choice('publishing.status.blocked', count($exception->report->blocking()));

            return to_route('websites.show', $website)->with('error', $message);
        } catch (PublishedWebsiteLimitReached) {
            return to_route('websites.show', $website)
                ->with('error', __('publishing.status.limit_reached'))
                ->with('upgrade', 'websites.published.max');
        }

        return back(fallback: route('websites.show', $website))->with('status', __(
            $wasLive ? 'publishing.status.updated' : 'publishing.status.published',
            ['address' => SiteAddress::display($website->slug), 'version' => $version->number],
        ));
    }

    public function destroy(Website $website, UnpublishWebsite $unpublish): RedirectResponse
    {
        Gate::authorize('update', $website);

        $unpublish->handle($website);

        return back(fallback: route('websites.show', $website))->with('status', __('publishing.status.unpublished'));
    }
}
