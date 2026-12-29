<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Actions\DeleteNote;
use App\Modules\Crm\Actions\EditNote;
use App\Modules\Crm\Http\Requests\SaveNoteRequest;
use App\Modules\Crm\Models\CrmNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A note's author edits or deletes it (P3-04), from the lead's or the
 * contact's timeline, and goes back to the page they came from.
 */
class NoteController extends Controller
{
    public function update(SaveNoteRequest $request, CrmNote $note, EditNote $editNote): RedirectResponse
    {
        Gate::authorize('update', $note);

        $editNote->handle($note, $request->body());

        return redirect()->back(fallback: $this->subjectUrl($note))->with('status', __('crm.notes.updated'));
    }

    public function destroy(CrmNote $note, DeleteNote $deleteNote): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $deleteNote->handle($note);

        return redirect()->back(fallback: $this->subjectUrl($note))->with('status', __('crm.notes.deleted'));
    }

    private function subjectUrl(CrmNote $note): string
    {
        return $note->lead_id !== null ? route('leads.show', $note->lead_id) : route('contacts.show', $note->contact_id);
    }
}
