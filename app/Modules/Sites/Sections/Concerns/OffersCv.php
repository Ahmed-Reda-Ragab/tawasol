<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections\Concerns;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\CvToggleField;
use App\Modules\Sites\DTOs\SiteContext;
use Illuminate\Routing\Exceptions\UrlGenerationException;

/**
 * The Download CV button of a section with a CvToggleField (P2-18), for its view: the CV in
 * the page's language, else the other language's, else no button. The owner's preview
 * downloads through the dashboard; a public page through its own site address.
 */
trait OffersCv
{
    /**
     * @param  array<string, mixed>  $content  the section's values in the page language
     * @return array{url: string, locale: Locale, fallback: bool}|null
     */
    protected function cvButton(array $content, SiteContext $site): ?array
    {
        $locale = ($content[CvToggleField::KEY] ?? false) === true ? $site->profile?->cvLocaleFor($site->locale) : null;

        if ($locale === null) {
            return null;
        }

        try {
            $url = $site->preview
                ? route('profile.cv.show', ['locale' => $locale->value])
                : route('sites.cv.show', ['locale' => $locale->value], false);
        } catch (UrlGenerationException) {
            return null;
        }

        return ['url' => $url, 'locale' => $locale, 'fallback' => $locale !== $site->locale];
    }
}
