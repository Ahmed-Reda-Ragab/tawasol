<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\ReceiveSiteForm;
use App\Modules\Sites\DTOs\Forms\FormOutcome;
use App\Modules\Sites\Enums\FormOutcomeStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\FormResults;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Sites\Services\PublicSites;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Sites\Services\SiteSeo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The public form endpoint (P1-11, plan §6.2): POST {slug}.{sites.domain}/forms, route
 * sites.forms.store, for every form section of a published website. ReceiveSiteForm does
 * the work; this answers in the way the form was sent.
 *
 * - With JavaScript (Accept: application/json): {ok, message, whatsapp} on success, else a
 *   422 (or 503 when storing failed) with {ok: false, message, errors, token}.
 * - Without: 303 to the page at the form's anchor with ?form_result={key}; the page then
 *   shows the thank-you message, or the errors and the visitor's answers (FormResults).
 *
 * Stateless like the rest of the public site: no session, no cookie, no CSRF token. The
 * form's signed token, the honeypot, Turnstile, the rate limits (route middleware
 * throttle:site-forms) and the size limit (LimitPayload) stand in for them.
 */
class PublicSiteFormController extends Controller
{
    public function store(Request $request, PublicSites $sites, PublicSitePage $pages, ReceiveSiteForm $receive, FormResults $results, SiteSeo $seo, string $site): Response|JsonResponse|RedirectResponse
    {
        $website = $sites->find($site);

        if ($website === null || ! $website->isLive() || $website->getAttribute('published_version_number') === null || $sites->contentVersion($website) === null) {
            return $pages->refuse($request, 'not_found', 404, locale: $website?->default_locale);
        }

        $snapshot = $sites->snapshot($website);
        $outcome = $receive->handle($website, $snapshot, $request);

        if ($outcome === null) {
            return $pages->refuse($request, 'form_unavailable', 404, locale: $website->default_locale);
        }

        if ($request->expectsJson()) {
            return $this->json($outcome);
        }

        return $this->redirect($website, $outcome, $results, $seo->locales($snapshot)[0]);
    }

    private function json(FormOutcome $outcome): JsonResponse
    {
        if ($outcome->isSent()) {
            return response()->json(['ok' => true, 'message' => $outcome->message, 'whatsapp' => $outcome->whatsapp]);
        }

        return response()->json([
            'ok' => false,
            'message' => $outcome->message,
            'errors' => $outcome->errors,
            'token' => $outcome->token,
        ], $outcome->status === FormOutcomeStatus::Failed ? 503 : 422);
    }

    private function redirect(Website $website, FormOutcome $outcome, FormResults $results, Locale $default): RedirectResponse
    {
        $key = $results->keep($website->id, [
            'section' => $outcome->sectionId,
            'errors' => $outcome->errors,
            'old' => $outcome->old,
            'sent' => $outcome->isSent(),
            'whatsapp' => $outcome->whatsapp,
        ]);
        $page = SiteAddress::url($website->slug, $outcome->locale, $default);

        return redirect()->to($page.'?'.FormResults::QUERY.'='.$key.($outcome->anchor !== '' ? '#'.$outcome->anchor : ''), 303);
    }
}
