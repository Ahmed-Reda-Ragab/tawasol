<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Models\Website;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Saves the owner's SEO settings (P1-24, P2-09) to the draft. Like every other change, they
 * reach the public site with the next publish. An empty title or description shows
 * the one generated from the live profile instead (SiteSeo).
 *
 * The values of a language the website is not in now (turned off) are kept, so turning it
 * on again brings them back. An empty favicon or verification token is removed.
 *
 * The image chosen as the favicon is marked (Website::FAVICON) and its png conversions
 * (Website::FAVICON_SIZES) are queued on the media queue unless they exist already.
 */
final class UpdateWebsiteSeo
{
    public function __construct(private readonly FileManipulator $files) {}

    /**
     * @param  array{index: bool, title: array<string, string>, description: array<string, string>, image: array<string, string|null>, favicon?: string|null, google_site_verification?: string|null}  $settings  validated
     */
    public function handle(Website $website, array $settings): void
    {
        $stored = is_array($website->seo) ? $website->seo : [];
        $seo = ['index' => $settings['index']];

        foreach (['title', 'description', 'image'] as $key) {
            $seo[$key] = [...(is_array($stored[$key] ?? null) ? $stored[$key] : []), ...$settings[$key]];
        }

        foreach (['favicon', 'google_site_verification'] as $key) {
            $value = $settings[$key] ?? null;

            if (is_string($value) && $value !== '') {
                $seo[$key] = $value;
            }
        }

        $website->update(['seo' => $seo]);

        if (isset($seo['favicon'])) {
            $this->prepareFavicon($website, $seo['favicon']);
        }
    }

    private function prepareFavicon(Website $website, string $uuid): void
    {
        $image = $website->libraryImages()->where('uuid', $uuid)->first();

        if (! $image instanceof Media) {
            return;
        }

        if ($image->getCustomProperty(Website::FAVICON) !== true) {
            $image->setCustomProperty(Website::FAVICON, true)->save();
        }

        $missing = array_values(array_filter(
            array_keys(Website::FAVICON_SIZES),
            static fn (string $conversion): bool => ! $image->hasGeneratedConversion($conversion),
        ));

        if ($missing !== []) {
            $this->files->createDerivedFiles($image, $missing, onlyMissing: true, queueAll: true);
        }
    }
}
