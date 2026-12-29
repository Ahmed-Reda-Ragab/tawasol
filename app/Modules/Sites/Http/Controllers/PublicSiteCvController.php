<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Profile\Contracts\ProfileCvs;
use App\Modules\Profile\DTOs\CvFile;
use App\Modules\Sites\DTOs\Fields\CvToggleField;
use App\Modules\Sites\DTOs\Fields\Field;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Sites\Services\PublicSites;
use App\Modules\Sites\Services\SectionRegistry;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * The owner's CV in one language, downloaded from their public website (P2-18) at
 * {site}.{sites.domain}/cv/{locale}. Only while the website is live (published, not
 * suspended) and its published version has a hero or about section with the Download CV
 * button on; {locale} is the CV's language, which may differ from the page's when the
 * page falls back to the other language's CV. Anything else is the site's 404.
 *
 * The PDF is streamed from the private disk as an attachment with a safe ASCII file name;
 * nosniff, private caching and noindex keep browsers and search engines from treating it
 * as a page.
 */
class PublicSiteCvController extends Controller
{
    public function show(
        Request $request,
        PublicSites $sites,
        PublicSitePage $pages,
        SectionRegistry $registry,
        WorkspaceResolver $workspaces,
        CurrentWorkspace $current,
        ProfileCvs $cvs,
        string $site,
        string $locale,
    ): Response {
        $language = Locale::from($locale);
        $website = $sites->find($site);
        $cv = $website !== null && $this->offersCv($sites, $registry, $website) ? $this->cvOf($website, $language, $workspaces, $current, $cvs) : null;

        if ($cv === null) {
            return $pages->status('not_found', 404, $website->default_locale ?? $language);
        }

        return Storage::disk($cv->disk)->download($cv->path, $cv->downloadName(), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * Whether the website is live and a section of its published version has its Download CV
     * button (a CvToggleField) on.
     */
    private function offersCv(PublicSites $sites, SectionRegistry $registry, Website $website): bool
    {
        if ($website->status === WebsiteStatus::Suspended || ! $website->isLive() || $website->getAttribute('published_version_number') === null) {
            return false;
        }

        $snapshot = $sites->snapshot($website);
        $page = is_array($snapshot['pages'][0] ?? null) ? $snapshot['pages'][0] : [];

        foreach (is_array($page['sections'] ?? null) ? $page['sections'] : [] as $section) {
            $type = is_array($section) && is_string($section['type'] ?? null) ? $registry->find($section['type']) : null;
            $toggles = $type === null ? [] : array_filter($type->fields(), static fn (Field $field): bool => $field instanceof CvToggleField);

            foreach (is_array($section['content'] ?? null) ? $section['content'] : [] as $values) {
                foreach ($toggles as $toggle) {
                    if (is_array($values) && ($values[$toggle->key] ?? false) === true) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * The CV in the language, read inside the website's workspace, or null.
     */
    private function cvOf(Website $website, Locale $language, WorkspaceResolver $workspaces, CurrentWorkspace $current, ProfileCvs $cvs): ?CvFile
    {
        $workspace = $workspaces->find($website->workspace_id);

        return $workspace === null ? null : $current->runAs($workspace, static fn (): ?CvFile => $cvs->find($language));
    }
}
