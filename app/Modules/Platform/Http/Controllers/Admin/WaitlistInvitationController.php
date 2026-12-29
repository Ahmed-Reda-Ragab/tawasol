<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Platform\Actions\ApproveWaitlistEntry;
use App\Modules\Platform\Models\WaitlistEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Approving a waitlist entry (P2-16): a single-use invite and its emailed link. Approving
 * an entry again sends a fresh link. Audited by the action.
 */
class WaitlistInvitationController extends Controller
{
    public function store(Request $request, WaitlistEntry $waitlistEntry, ApproveWaitlistEntry $approve): RedirectResponse
    {
        /** @var User $staff */
        $staff = $request->user();
        $resent = $waitlistEntry->invite_id !== null;

        $approve->handle($waitlistEntry, $staff);

        return back(fallback: route('admin.waitlist.index'))->with('status', __($resent ? 'beta.waitlist.resent' : 'beta.waitlist.approved', ['email' => $waitlistEntry->email]));
    }
}
