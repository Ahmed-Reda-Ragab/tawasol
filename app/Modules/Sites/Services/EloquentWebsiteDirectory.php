<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;

/**
 * Reads through the workspace scope, so another workspace's ids are unknown.
 */
final class EloquentWebsiteDirectory implements WebsiteDirectory
{
    public function __construct(private readonly SectionLabels $labels) {}

    public function names(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Website::query()
            ->withTrashed()
            ->whereKey(array_values(array_unique($ids)))
            ->pluck('name', 'id')
            ->all();
    }

    public function presets(): array
    {
        return Website::query()->oldest('id')->pluck('preset_key', 'id')->all();
    }

    public function sectionName(string $sectionId): ?string
    {
        $section = PageSection::query()->find($sectionId);

        if ($section === null) {
            return null;
        }

        $contentLocale = Website::query()->withTrashed()->find($section->website_id)->default_locale ?? Locale::current();

        return $this->labels->sectionName($section, $contentLocale);
    }
}
