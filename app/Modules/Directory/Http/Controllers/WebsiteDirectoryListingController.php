<?php

declare(strict_types=1);

namespace App\Modules\Directory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Directory\Actions\JoinDirectory;
use App\Modules\Directory\Actions\LeaveDirectory;
use App\Modules\Directory\Exceptions\RemovedFromDirectory;
use App\Modules\Directory\Http\Requests\DirectoryListingRequest;
use App\Modules\Sites\Contracts\WebsiteList;
use Illuminate\Http\RedirectResponse;

/**
 * The owner puts a website in the directory (update) or takes it out (destroy), from the
 * website page. Another workspace's website is a 404.
 */
class WebsiteDirectoryListingController extends Controller
{
    public function __construct(private readonly WebsiteList $websites) {}

    public function update(DirectoryListingRequest $request, string $website, JoinDirectory $join): RedirectResponse
    {
        $this->ensureOwned($website);

        try {
            $join->handle($website, $request->choice());
        } catch (RemovedFromDirectory) {
            return to_route('websites.show', $website)->with('error', __('directory.listing.removed'));
        }

        return to_route('websites.show', $website)->with('status', __('directory.listing.saved'));
    }

    public function destroy(string $website, LeaveDirectory $leave): RedirectResponse
    {
        $this->ensureOwned($website);

        $leave->handle($website);

        return to_route('websites.show', $website)->with('status', __('directory.listing.left'));
    }

    private function ensureOwned(string $websiteId): void
    {
        foreach ($this->websites->all() as $website) {
            if ($website->id === $websiteId) {
                return;
            }
        }

        abort(404);
    }
}
