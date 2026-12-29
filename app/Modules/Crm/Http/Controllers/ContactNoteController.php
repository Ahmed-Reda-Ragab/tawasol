<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\AddNote;
use App\Modules\Crm\Http\Requests\SaveNoteRequest;
use App\Modules\Crm\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A new note on a contact (P3-04), written from the contact's page.
 */
class ContactNoteController extends Controller
{
    public function store(SaveNoteRequest $request, Contact $contact, AddNote $addNote): RedirectResponse
    {
        Gate::authorize('update', $contact);

        /** @var User $author */
        $author = $request->user();

        $addNote->handle($contact, $author, $request->body());

        return to_route('contacts.show', $contact)->with('status', __('crm.notes.added'));
    }
}
