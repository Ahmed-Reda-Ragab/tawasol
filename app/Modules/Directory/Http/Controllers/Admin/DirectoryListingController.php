<?php

declare(strict_types=1);

namespace App\Modules\Directory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Directory\Actions\ModerateListing;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The directory for staff: every listing, newest first, and taking one out (destroy) or
 * letting it back in (update), each with a reason.
 */
class DirectoryListingController extends Controller
{
    public function index(WebsiteModeration $websites, DirectoryCatalog $catalog): View
    {
        $listings = DirectoryListing::withoutWorkspaceScope()->latest('listed_at')->latest('id')->paginate(25);
        $overviews = [];

        foreach ($listings as $listing) {
            $overviews[$listing->website_id] = $websites->find($listing->website_id);
        }

        return view('admin.directory.index', [
            'listings' => $listings,
            'websites' => $overviews,
            'categories' => $catalog->categories(),
            'governorates' => $catalog->governorates(),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function update(Request $request, string $listing, ModerateListing $moderate): RedirectResponse
    {
        $moderate->restore($this->find($listing), $this->staff($request), $this->reason($request));

        return to_route('admin.directory.index')->with('status', __('directory.admin.restored'));
    }

    public function destroy(Request $request, string $listing, ModerateListing $moderate): RedirectResponse
    {
        $moderate->remove($this->find($listing), $this->staff($request), $this->reason($request));

        return to_route('admin.directory.index')->with('status', __('directory.admin.removed'));
    }

    private function find(string $listing): DirectoryListing
    {
        return DirectoryListing::withoutWorkspaceScope()->findOrFail($listing);
    }

    private function staff(Request $request): User
    {
        /** @var User $staff */
        $staff = $request->user();

        return $staff;
    }

    private function reason(Request $request): string
    {
        return (string) $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:255']],
            [],
            ['reason' => __('admin.websites.reason')],
        )['reason'];
    }
}
