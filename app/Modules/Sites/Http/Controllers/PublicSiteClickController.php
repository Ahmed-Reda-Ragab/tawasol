<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Crm\Contracts\ContactIntents;
use App\Modules\Crm\DTOs\ContactIntent;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Sites\Services\PublicSites;
use App\Modules\Sites\Services\SiteSeo;
use App\Support\Privacy\IpHash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Counts a click on a WhatsApp button of a published website (P1-44): POST
 * {slug}.{sites.domain}/clicks with section_id and locale, sent by navigator.sendBeacon
 * while wa.me opens (resources/js/site/whatsapp.js). Route sites.clicks.store.
 *
 * The section must be a WhatsApp section of the published snapshot. The click becomes a
 * contact_intent_events row in the CRM (Crm\Contracts\ContactIntents) with the hash of the
 * visitor's IP and nothing else about them. Stateless, rate limited (throttle:site-clicks)
 * and size limited like the form endpoint; it answers 204 with no body.
 */
class PublicSiteClickController extends Controller
{
    public function store(Request $request, PublicSites $sites, PublicSitePage $pages, SiteSeo $seo, ContactIntents $intents, string $site): Response|JsonResponse
    {
        $website = $sites->find($site);

        if ($website === null || ! $website->isLive() || $website->getAttribute('published_version_number') === null || $sites->contentVersion($website) === null) {
            return $pages->refuse($request, 'not_found', 404, locale: $website?->default_locale);
        }

        $snapshot = $sites->snapshot($website);
        $sectionId = $request->input('section_id');

        if (! is_string($sectionId) || ! $this->isWhatsAppSection($snapshot, $sectionId)) {
            return $pages->refuse($request, 'not_found', 404, locale: $website->default_locale);
        }

        $locales = $seo->locales($snapshot);
        $locale = Locale::tryFrom(is_string($request->input('locale')) ? $request->input('locale') : '');

        $intents->record(new ContactIntent(
            workspaceId: $website->workspace_id,
            websiteId: $website->id,
            sectionId: $sectionId,
            kind: ContactIntent::WHATSAPP_CLICK,
            locale: (in_array($locale, $locales, true) ? $locale : $locales[0])->value,
            ipHash: IpHash::of($request->ip()),
        ));

        return response()->noContent();
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function isWhatsAppSection(array $snapshot, string $sectionId): bool
    {
        foreach (is_array($snapshot['pages'] ?? null) ? $snapshot['pages'] : [] as $page) {
            foreach (is_array($page['sections'] ?? null) ? $page['sections'] : [] as $section) {
                if (($section['id'] ?? null) === $sectionId) {
                    return ($section['type'] ?? null) === 'whatsapp';
                }
            }
        }

        return false;
    }
}
