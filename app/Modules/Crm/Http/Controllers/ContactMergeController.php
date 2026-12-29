<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Crm\Actions\MergeContacts;
use App\Modules\Crm\Http\Requests\MergeContactsRequest;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Services\ContactSearch;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Merging a duplicate into a contact (P3-03), from the contact's page. create lists
 * the likely duplicates (same email, phone or name) or the contacts matching a search,
 * and once one is picked (?duplicate=) previews what moves; store merges it. The
 * contact whose page it is stays; the duplicate is deleted.
 */
class ContactMergeController extends Controller
{
    private const int CANDIDATES = 10;

    public function create(Request $request, Contact $contact, MergeContacts $merge): View
    {
        Gate::authorize('update', $contact);

        $search = ContactSearch::clean($request->query('q'));
        $duplicateId = $request->query('duplicate');
        $duplicate = is_string($duplicateId) && $duplicateId !== $contact->id ? Contact::query()->find($duplicateId) : null;

        if ($duplicate !== null) {
            Gate::authorize('update', $duplicate);
        }

        return view('contacts.merge', [
            'contact' => $contact,
            'search' => $search,
            'candidates' => $duplicate === null ? $this->candidates($contact, $search) : new Collection,
            'duplicate' => $duplicate,
            'preview' => $duplicate !== null ? $merge->preview($contact, $duplicate) : null,
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function store(MergeContactsRequest $request, Contact $contact, MergeContacts $merge): RedirectResponse
    {
        Gate::authorize('update', $contact);

        $duplicate = $request->duplicateId() !== $contact->id ? Contact::query()->find($request->duplicateId()) : null;

        if ($duplicate === null) {
            return to_route('contacts.merge.create', $contact)->withErrors(['duplicate' => __('crm.merge.gone')]);
        }

        Gate::authorize('update', $duplicate);

        /** @var User $member */
        $member = $request->user();

        try {
            $merge->handle($contact, $duplicate, $member);
        } catch (ModelNotFoundException) {
            return to_route('contacts.merge.create', $contact)->withErrors(['duplicate' => __('crm.merge.gone')]);
        }

        return to_route('contacts.show', $contact)->with('status', __('crm.merge.merged', ['name' => $duplicate->displayName()]));
    }

    /**
     * The contacts matching the search, else the ones sharing the contact's email,
     * phone number or name.
     *
     * @return Collection<int, Contact>
     */
    private function candidates(Contact $contact, ?string $search): Collection
    {
        $query = Contact::query()->whereKeyNot($contact->id)->withCount('leads');

        if ($search !== null) {
            return ContactSearch::apply($query, $search)->orderByDesc('last_activity_at')->limit(self::CANDIDATES)->get();
        }

        $name = $contact->name !== null && trim($contact->name) !== '' ? mb_strtolower(trim($contact->name)) : null;

        if ($contact->email_normalized === null && $contact->phone_e164 === null && $name === null) {
            return new Collection;
        }

        return $query
            ->where(static function (Builder $match) use ($contact, $name): void {
                $match->when($contact->email_normalized !== null, static fn (Builder $query): Builder => $query->orWhere('email_normalized', $contact->email_normalized))
                    ->when($contact->phone_e164 !== null, static fn (Builder $query): Builder => $query->orWhere('phone_e164', $contact->phone_e164))
                    ->when($name !== null, static fn (Builder $query): Builder => $query->orWhereRaw('lower(trim(name)) = ?', [$name]));
            })
            ->orderByDesc('last_activity_at')
            ->limit(self::CANDIDATES)
            ->get();
    }
}
