<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\AddNote;
use App\Modules\Crm\Http\Requests\SaveNoteRequest;
use App\Modules\Crm\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A new note on a lead (P3-04), written from the lead's page.
 */
class LeadNoteController extends Controller
{
    public function store(SaveNoteRequest $request, Lead $lead, AddNote $addNote): RedirectResponse
    {
        Gate::authorize('update', $lead);

        /** @var User $author */
        $author = $request->user();

        $addNote->handle($lead, $author, $request->body());

        return to_route('leads.show', $lead)->with('status', __('crm.notes.added'));
    }
}
