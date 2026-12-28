<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Models\Website;

/**
 * Saves the owner's SEO settings (P1-24) to the draft. Like every other change, they
 * reach the public site with the next publish. An empty title or description shows
 * the one generated from the live profile instead (SiteSeo).
 */
final class UpdateWebsiteSeo
{
    /**
     * @param  array{index: bool, title: array<string, string>, description: array<string, string>, image: array<string, string|null>}  $settings  validated
     */
    public function handle(Website $website, array $settings): void
    {
        $website->update(['seo' => $settings]);
    }
}
