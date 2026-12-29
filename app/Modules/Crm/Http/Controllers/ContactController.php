<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Tag;
use App\Modules\Crm\Services\ContactLinks;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * A contact's page, the first part of P3-03: how to reach them, their tags
 * and notes (P3-07, P3-04), every lead they sent and one timeline of all of
 * it. Editing and merging contacts come with the rest of P3-03.
 */
class ContactController extends Controller
{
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
}
