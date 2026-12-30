<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Platform\Actions\SuspendWebsite;
use App\Modules\Platform\Actions\UnsuspendWebsite;
use App\Modules\Platform\Http\Requests\WebsiteSuspensionRequest;
use App\Modules\Sites\Contracts\WebsiteModeration;
use Illuminate\Http\RedirectResponse;

/**
 * Suspending a website (store) and lifting the suspension (destroy), each with a
 * required reason that goes to the audit log (P1-20).
 */
class WebsiteSuspensionController extends Controller
{
    public function store(WebsiteSuspensionRequest $request, string $website, WebsiteModeration $websites, SuspendWebsite $suspend): RedirectResponse
    {
        $overview = $websites->find($website) ?? abort(404);

        if ($overview->isDeleted()) {
            return to_route('admin.websites.show', $overview->id)->with('error', __('admin.websites.deleted_notice'));
        }

        /** @var User $staff */
        $staff = $request->user();

        $suspend->handle($overview->id, $request->reason(), $request->ownerMessage(), $staff);

        return to_route('admin.websites.show', $overview->id)->with('status', __('admin.websites.suspended', ['name' => $overview->name]));
    }

    public function destroy(WebsiteSuspensionRequest $request, string $website, WebsiteModeration $websites, UnsuspendWebsite $unsuspend): RedirectResponse
    {
        $overview = $websites->find($website) ?? abort(404);

        /** @var User $staff */
        $staff = $request->user();

        if ($unsuspend->handle($overview->id, $request->reason(), $staff) === null) {
            return to_route('admin.websites.show', $overview->id)->with('error', __('admin.websites.not_suspended'));
        }

        return to_route('admin.websites.show', $overview->id)->with('status', __('admin.websites.unsuspended', ['name' => $overview->name]));
    }
}
