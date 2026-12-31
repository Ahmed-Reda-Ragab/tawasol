<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Http\Requests\UpdateLeadDetailsRequest;
use App\Modules\Crm\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A lead's priority, and its source when the one worked out on arrival is not right (S24).
 */
class LeadDetailsController extends Controller
{
    public function update(UpdateLeadDetailsRequest $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $lead->update(['priority' => $request->priority(), 'source' => $request->source()]);

        return to_route('leads.show', $lead)->with('status', __('crm.details.saved'));
    }
}
