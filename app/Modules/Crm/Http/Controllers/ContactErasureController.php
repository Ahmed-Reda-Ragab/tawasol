<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\EraseContact;
use App\Modules\Crm\Http\Requests\EraseContactRequest;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Erases the contact of a lead at their request (P3-13), from the lead's page:
 * across all their leads, with the member's password. Another workspace's lead
 * is not found.
 */
class ContactErasureController extends Controller
{
    public function store(EraseContactRequest $request, Lead $lead, EraseContact $erase): RedirectResponse
    {
        Gate::authorize('update', $lead);

        /** @var User $member */
        $member = $request->user();
        $contact = Contact::withTrashed()->findOrFail($lead->contact_id);

        $erase->handle($contact, $member);

        return to_route('leads.show', $lead)->with('status', __('data.erasure.done'));
    }
}
