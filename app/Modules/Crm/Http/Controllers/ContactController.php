<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Http\Requests\UpdateContactRequest;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Tag;
use App\Modules\Crm\Services\ContactLinks;
use App\Modules\Crm\Services\ContactSearch;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Contacts (P3-03): the list with its search; a contact's page with how to reach
 * them, their tags and notes (P3-07, P3-04), every lead they sent and one timeline
 * of all of it (submissions, status changes, notes, follow-ups, merges); and their
 * details, edited by any member. Merging is ContactMergeController.
 */
class ContactController extends Controller
{
    private const int PER_PAGE = 20;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Contact::class);

        $search = ContactSearch::clean($request->query('q'));

        $contacts = Contact::query()
            ->when($search !== null, static fn ($query) => ContactSearch::apply($query, (string) $search))
            ->withCount('leads')
            ->with('tags')
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('contacts.index', [
            'contacts' => $contacts,
            'search' => $search,
            'hasContacts' => $search === null ? $contacts->total() > 0 : Contact::query()->exists(),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function show(Contact $contact, WebsiteDirectory $websites): View
    {
        Gate::authorize('view', $contact);

        $contact->load([
            'tags',
            'leads' => static fn ($leads) => $leads->latest()->latest('id'),
            'activities.actor',
            'activities.note',
            'activities.lead',
        ]);

        $websiteIds = $contact->leads->pluck('website_id')->filter()->unique()->values()->all();

        return view('contacts.show', [
            'contact' => $contact,
            'links' => [
                'call' => ContactLinks::call($contact->phone_e164, $contact->phone),
                'whatsapp' => ContactLinks::whatsapp($contact->phone_e164, $contact->name, (Locale::tryFrom((string) $contact->locale) ?? Locale::current())->value),
                'email' => ContactLinks::email($contact->email),
            ],
            'websiteNames' => $websites->names(array_values(array_map(strval(...), $websiteIds))),
            'tags' => Tag::query()->orderBy('name')->get(),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function edit(Contact $contact): View
    {
        Gate::authorize('update', $contact);

        return view('contacts.edit', [
            'contact' => $contact,
            'stages' => ContactLifecycleStage::cases(),
        ]);
    }

    public function update(UpdateContactRequest $request, Contact $contact): RedirectResponse
    {
        Gate::authorize('update', $contact);

        $contact->update($request->details());

        return to_route('contacts.show', $contact)->with('status', __('crm.contacts.edit.saved'));
    }
}
