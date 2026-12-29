<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Actions\SyncTags;
use App\Modules\Crm\Http\Requests\SyncTagsRequest;
use App\Modules\Crm\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The tags on one contact (P3-07), set from the contact's page. Every lead of
 * the contact shows them in the leads list.
 */
class ContactTagController extends Controller
{
    public function update(SyncTagsRequest $request, Contact $contact, SyncTags $syncTags): RedirectResponse
    {
        Gate::authorize('update', $contact);

        $syncTags->handle($contact, $request->tagIds(), $request->newTagName());

        return to_route('contacts.show', $contact)->with('status', __('crm.tags.saved'));
    }
}
