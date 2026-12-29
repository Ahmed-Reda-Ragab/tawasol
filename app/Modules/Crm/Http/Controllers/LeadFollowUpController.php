<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\SetFollowUp;
use App\Modules\Crm\Http\Requests\UpdateFollowUpRequest;
use App\Modules\Crm\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * A lead's follow-up (P3-05), from its page: update sets it from a quick pick or a
 * custom day and time; destroy clears it. A closed lead takes no follow-up.
 */
class LeadFollowUpController extends Controller
{
    public function update(UpdateFollowUpRequest $request, Lead $lead, SetFollowUp $setFollowUp): RedirectResponse
    {
        Gate::authorize('update', $lead);

        if ($lead->status->isClosed()) {
            return to_route('leads.show', $lead)->withErrors(['pick' => __('crm.follow_up.closed')]);
        }

        /** @var User $member */
        $member = $request->user();
        $setFollowUp->handle($lead, $request->followUpAt(), $member);

        return to_route('leads.show', $lead)->with('status', __('crm.follow_up.saved'));
    }

    public function destroy(Request $request, Lead $lead, SetFollowUp $setFollowUp): RedirectResponse
    {
        Gate::authorize('update', $lead);

        /** @var User $member */
        $member = $request->user();
        $setFollowUp->handle($lead, null, $member);

        return to_route('leads.show', $lead)->with('status', __('crm.follow_up.cleared'));
    }
}
