<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Actions\SyncTags;
use App\Modules\Crm\Http\Requests\SyncTagsRequest;
use App\Modules\Crm\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The tags on one lead (P3-07), set from the lead's page.
 */
class LeadTagController extends Controller
{
    public function update(SyncTagsRequest $request, Lead $lead, SyncTags $syncTags): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $syncTags->handle($lead, $request->tagIds(), $request->newTagName());

        return to_route('leads.show', $lead)->with('status', __('crm.tags.saved'));
    }
}
