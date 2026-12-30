<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\PlanCredits;
use App\Modules\Invitations\Services\InviteLinks;
use App\Modules\Platform\Contracts\BetaAccess;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;

/**
 * "Invite a colleague": the workspace's link with ways to share it, and what it brought.
 */
class ColleagueInviteController extends Controller
{
    public function index(CurrentWorkspace $current, InviteLinks $links, PlanCredits $credits, BetaAccess $beta): View
    {
        $workspace = $current->require();

        return view('invites.index', [
            'link' => route('home', ['ref' => 'invite', 'code' => $links->current()->code]),
            'results' => $links->results($workspace->id),
            'keptDays' => $credits->keptDays($workspace->id),
            'rewardDays' => (int) config('invitations.reward_days', 14),
            'maxRewards' => (int) config('invitations.max_rewards_per_year', 6),
            'signUpIsOpen' => $beta->isOpen(),
        ]);
    }
}
