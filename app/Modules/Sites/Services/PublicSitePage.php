<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Foundation\Vite;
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
 * so publishing (a new number) or a profile or catalog change (a new content_version,
 * Workspace\Listeners\BumpContentVersion) is seen on the next request, with no purge.
 * {origin} is a short hash of the request's scheme and host and the asset build, so a
 * new address or a deploy never serves HTML with stale links or stylesheets.
 *
 * Every page ends with a "Report this site" link (P1-21).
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
    ) {}

    public function cacheKey(Website $website, int $number, Locale $locale, int $contentVersion, Request $request): string
    {
        $origin = hash('xxh32', $request->getSchemeAndHttpHost().'|'.($this->vite->manifestHash() ?? 'hot'));

        return "site:{$website->id}:v{$number}:{$locale->value}:{$contentVersion}:{$origin}";
    }

    /**
     * The page's HTML, from the cache when it is there.
     */
    public function html(Website $website, int $number, Locale $locale, int $contentVersion, Request $request): string
    {
        $ttl = (int) config('sites.cache.ttl', 600);
        $render = fn (): string => $this->render($website, $locale);

        if ($ttl <= 0) {
            return $render();
        }

        /** @var string */
        return $this->sites->store()->remember($this->cacheKey($website, $number, $locale, $contentVersion, $request), $ttl, $render);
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

    private function render(Website $website, Locale $locale): string
    {
        $workspace = $this->workspaces->find($website->workspace_id)
            ?? throw new RuntimeException('The workspace of a published website is gone.');
        $snapshot = $this->sites->snapshot($website);

        return $this->current->runAs($workspace, function () use ($website, $snapshot, $locale): string {
            $theme = $this->themes->for(
                $website,
                is_string($snapshot['template_key'] ?? null) ? $snapshot['template_key'] : null,
                is_array($snapshot['style'] ?? null) ? $snapshot['style'] : [],
            );
            $site = new SiteContext($locale, $this->profiles->current($locale));
            $seo = $this->seo->for($website->slug, $snapshot, $locale, $site->profile);
            $locales = $this->seo->locales($snapshot);

            return $this->views->make('sites.page', [
                'theme' => $theme,
                'site' => $site,
                'websiteName' => is_string($snapshot['name'] ?? null) ? $snapshot['name'] : $website->name,
                'sections' => $this->renderer->renderSections($theme->key, $this->sections($website, $snapshot), $site),
                'previewBar' => null,
                'seo' => $seo,
                'reportUrl' => $this->reportUrl($website, $locale),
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
     * The "Report this site" form (P1-21) on the app's own address, never the website's
     * host, in the page's language.
     */
    private function reportUrl(Website $website, Locale $locale): string
    {
        return rtrim((string) config('app.url'), '/').route('abuse-reports.create', ['site' => $website->slug, 'lang' => $locale->value], false);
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
