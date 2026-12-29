<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * The websites in the workspace export (P3-13): websites.json holds each website
 * with its pages and each page's sections in their order, as the owner edits
 * them (the draft, not the published snapshots). Deleted websites are left out.
 */
final class SitesWorkspaceExport implements WorkspaceExportSection
{
    /**
     * @return array{websites: list<array<string, mixed>>}
     */
    public function export(): array
    {
        $websites = Website::query()
            ->with('pages.sections')
            ->oldest('id')
            ->get();

        return [
            'websites' => $websites->map(static fn (Website $website): array => self::row($website) + [
                'pages' => $website->pages->map(static fn (WebsitePage $page): array => self::row($page) + [
                    'sections' => $page->sections->map(static fn (PageSection $section): array => self::row($section))->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(Model $model): array
    {
        return Arr::except($model->attributesToArray(), ['workspace_id']);
    }
}
