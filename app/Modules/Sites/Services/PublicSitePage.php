<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Foundation\Vite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Renders a published website's page (P1-10): the version's snapshot, never the draft,
 * through the same sites/page view and SectionRenderer as the preview, with the live
 * profile and catalog (D10), inside the website's workspace.
 *
 * The HTML is kept in the cache store (config sites.cache) under
 *
 *     site:{website id}:v{version number}:{locale}:{workspace content_version}:{origin}
 *
 * so publishing (a new number) or a profile, catalog or plan change (a new content_version,
 * Workspace\Listeners\BumpContentVersion) is seen on the next request, with no purge.
 * {origin} is a short hash of the request's scheme and host and the asset build, so a
 * new address or a deploy never serves HTML with stale links or stylesheets. A page opened
 * with ?service={id} for a service its forms offer (a "Request this service" link, P1-45)
 * is drawn with that service chosen, so its key ends in :s{id}; any other query string
 * draws the plain page.
 *
 * The forms are drawn from the snapshot's form_schemas (FormSchemas::usePublished), the
 * schemas the intake endpoint validates against. Their tokens are left as placeholders
 * here and stamped per response (FormTokens::stamp), so a cached page never shares them.
 *
 * Every page ends with a "Report this site" link (P1-21), and with a "Made with Tawasol"
 * badge unless the plan includes branding.remove (P4-04).
 *
 * The Book Appointment section shows its form while appointments are on in the published
 * settings and still on in the live ones (P3-16): turning them off reaches the cached page
 * within its lifetime, and the endpoint refuses requests at once.
 *
 * A page that shows an image whose conversions are still queued (P2-03) leaves the image
 * out and is not cached, so the image appears as soon as its conversions are made.
 */
final class PublicSitePage
{
    public function __construct(
        private readonly PublicSites $sites,
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly SectionRenderer $renderer,
        private readonly ProfileReader $profiles,
        private readonly SiteThemeResolver $themes,
        private readonly SiteSeo $seo,
        private readonly ViewFactory $views,
        private readonly Vite $vite,
        private readonly FormSchemas $forms,
        private readonly FormResults $results,
        private readonly ImageSet $images,
        private readonly Entitlements $entitlements,
        private readonly Turnstile $turnstile,
    ) {}

    public function cacheKey(Website $website, int $number, Locale $locale, int $contentVersion, Request $request): string
    {
        $origin = hash('xxh32', $request->getSchemeAndHttpHost().'|'.($this->vite->manifestHash() ?? 'hot'));
        $service = $this->chosenService($website, $number, $request);

        return "site:{$website->id}:v{$number}:{$locale->value}:{$contentVersion}:{$origin}".($service !== null ? ":s{$service}" : '');
    }

    /**
     * The page's HTML, from the cache when it is there, with token placeholders.
     */
    public function html(Website $website, int $number, Locale $locale, int $contentVersion, Request $request): string
    {
        $ttl = (int) config('sites.cache.ttl', 600);

        if ($ttl <= 0) {
            return $this->render($website, $locale);
        }

        $store = $this->sites->store();
        $key = $this->cacheKey($website, $number, $locale, $contentVersion, $request);
        $cached = $store->get($key);

        if (is_string($cached)) {
            return $cached;
        }

        $html = $this->render($website, $locale);

        if (! $this->images->hasPending()) {
            $store->put($key, $html, $ttl);
        }

        return $html;
    }

    /**
     * The page drawn once, never cached, with the outcome of a form sent without JavaScript
     * (FormResults): the thank-you message, or the errors and the visitor's answers.
     *
     * @param  array{section: string, errors: array<string, list<string>>, old: array<string, mixed>, sent: bool, whatsapp: string|null}  $result
     */
    public function htmlWithResult(Website $website, Locale $locale, array $result, Request $request): string
    {
        $request->setLaravelSession($this->results->session($result));

        return $this->render($website, $locale);
    }

    /**
     * A refusal on a public website: {ok: false, message} for a script, else the localized
     * status page. $state is a key of site.status (not_found, form_unavailable, too_many…).
     *
     * @param  array<string, string>  $headers
     */
    public function refuse(Request $request, string $state, int $code, array $headers = [], ?Locale $locale = null): Response|JsonResponse
    {
        $input = $request->input('locale');
        $locale = (is_string($input) ? Locale::tryFrom($input) : null) ?? $locale ?? Locale::default();

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => __('site.status.'.$state.'.message', [], $locale->value)], $code, $headers);
        }

        return $this->status($state, $code, $locale)->withHeaders($headers);
    }

    /**
     * A page that is not the website: unknown address, not published, or suspended.
     * Localized, never indexed and never cached.
     */
    public function status(string $state, int $code, Locale $locale): Response
    {
        app()->setLocale($locale->value);

        return response()
            ->view('sites.status', ['state' => $state, 'locale' => $locale], $code)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }

    /**
     * A page of the website that is not its sections, drawn in its theme with the website's
     * name on top (sites/partials/plain-page): "privacy", the privacy notice its forms link to
     * (P4-11), or "missing", the website's own "page not found" (P4-13). Inside the website's
     * workspace, with the live profile, from the published snapshot.
     */
    public function plain(Website $website, Locale $locale, string $page): string
    {
        $workspace = $this->workspaces->find($website->workspace_id)
            ?? throw new RuntimeException('The workspace of a published website is gone.');
        $snapshot = $this->sites->snapshot($website);

        return $this->current->runAs($workspace, function () use ($website, $snapshot, $locale, $page): string {
            $locales = $this->seo->locales($snapshot);

            return $this->views->make('sites.partials.plain-page', [
                'page' => $page,
                'theme' => $this->themes->for(
                    $website,
                    is_string($snapshot['template_key'] ?? null) ? $snapshot['template_key'] : null,
                    is_array($snapshot['style'] ?? null) ? $snapshot['style'] : [],
                ),
                'site' => new SiteContext($locale, $this->profiles->current($locale)),
                'websiteName' => is_string($snapshot['name'] ?? null) ? $snapshot['name'] : $website->name,
                'homeUrl' => SiteAddress::url($website->slug, $locale, $locales[0] ?? null),
                'reportUrl' => $this->reportUrl($website, $locale),
                'turnstile' => $this->turnstile->enabled(),
            ])->render();
        });
    }

    private function render(Website $website, Locale $locale): string
    {
        $workspace = $this->workspaces->find($website->workspace_id)
            ?? throw new RuntimeException('The workspace of a published website is gone.');
        $snapshot = $this->sites->snapshot($website);
        $this->forms->usePublished(is_array($snapshot['form_schemas'] ?? null) ? $snapshot['form_schemas'] : []);

        return $this->current->runAs($workspace, function () use ($workspace, $website, $snapshot, $locale): string {
            $theme = $this->themes->for(
                $website,
                is_string($snapshot['template_key'] ?? null) ? $snapshot['template_key'] : null,
                is_array($snapshot['style'] ?? null) ? $snapshot['style'] : [],
            );
            $site = new SiteContext(
                $locale,
                $this->profiles->current($locale),
                appointments: AppointmentSettings::fromSettings($snapshot['settings'] ?? null)->enabled
                    && AppointmentSettings::fromSettings($website->settings)->enabled,
                websiteId: $website->id,
            );
            $seo = $this->seo->for($website->slug, $snapshot, $locale, $site->profile, $website->preset_key);
            $locales = $this->seo->locales($snapshot);

            return $this->views->make('sites.page', [
                'theme' => $theme,
                'site' => $site,
                'websiteName' => is_string($snapshot['name'] ?? null) ? $snapshot['name'] : $website->name,
                'sections' => $this->renderer->renderSections($theme->key, $this->sections($website, $snapshot), $site),
                'previewBar' => null,
                'headerAction' => HeaderAction::fromSettings($snapshot['settings'] ?? null),
                'seo' => $seo,
                'reportUrl' => $this->reportUrl($website, $locale),
                'madeWithUrl' => $this->entitlements->for($workspace)->allows('branding.remove') ? null : $this->madeWithUrl($website, $locale),
                'languageLinks' => array_values(array_map(
                    static fn (Locale $language): array => [
                        'locale' => $language,
                        'url' => SiteAddress::url($website->slug, $language, $locales[0]),
                    ],
                    array_filter($locales, static fn (Locale $language): bool => $language !== $locale),
                )),
            ])->render();
        });
    }

    /**
     * The ?service= of the request when the published forms offer that service, else null.
     */
    private function chosenService(Website $website, int $number, Request $request): ?string
    {
        $service = $request->query('service');

        if (! is_string($service) || $service === '') {
            return null;
        }

        return in_array($service, $this->sites->versionFacts($website, $number)['services'], true) ? $service : null;
    }

    /**
     * The "Report this site" form (P1-21) on the app's own address, never the website's
     * host, in the page's language.
     */
    private function reportUrl(Website $website, Locale $locale): string
    {
        return rtrim((string) config('app.url'), '/').route('abuse-reports.create', ['site' => $website->slug, 'lang' => $locale->value], false);
    }

    /**
     * Where the "Made with Tawasol" badge leads (P4-04, P4-09): Tawasol's own home page, in the
     * page's language, with ref=badge and the website's address (nothing about the visitor), so
     * the home page counts the referral (HomeController). Plans with branding.remove show no badge.
     */
    private function madeWithUrl(Website $website, Locale $locale): string
    {
        return rtrim((string) config('app.url'), '/').'/?'.http_build_query(['lang' => $locale->value, 'ref' => 'badge', 'site' => $website->slug]);
    }

    /**
     * The home page's sections from the snapshot, as unsaved models for the renderer.
     *
     * @param  array<string, mixed>  $snapshot
     * @return list<PageSection>
     */
    private function sections(Website $website, array $snapshot): array
    {
        $page = is_array($snapshot['pages'][0] ?? null) ? $snapshot['pages'][0] : [];
        $rows = is_array($page['sections'] ?? null) ? $page['sections'] : [];
        $sections = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['type'] ?? null) || ! is_string($row['variant'] ?? null)) {
                continue;
            }

            $section = new PageSection;
            $section->forceFill([
                'id' => $row['id'] ?? null,
                'workspace_id' => $website->workspace_id,
                'website_id' => $website->id,
                'page_id' => $page['id'] ?? null,
                'type' => $row['type'],
                'variant' => $row['variant'],
                'schema_version' => (int) ($row['schema_version'] ?? 1),
                'content' => is_array($row['content'] ?? null) ? $row['content'] : [],
                'binding' => is_array($row['binding'] ?? null) ? $row['binding'] : null,
                'settings' => is_array($row['settings'] ?? null) ? $row['settings'] : [],
                'is_visible' => true,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ]);
            $sections[] = $section;
        }

        return $sections;
    }
}
