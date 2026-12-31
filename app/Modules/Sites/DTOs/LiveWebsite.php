<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use Carbon\CarbonImmutable;

/**
 * A website visitors can open now, with its address in each published language.
 */
final readonly class LiveWebsite
{
    /**
     * @param  array<string, string>  $urls  locale code => URL, the default language first
     */
    public function __construct(
        public string $id,
        public string $workspaceId,
        public string $name,
        public string $presetKey,
        public array $urls,
        public ?CarbonImmutable $publishedAt,
    ) {}

    /**
     * Its page in this language, else in its default one.
     */
    public function urlIn(Locale $locale): string
    {
        return $this->urls[$locale->value] ?? array_values($this->urls)[0];
    }

    /**
     * The same page for a link in the directory, so its leads say they came from there.
     */
    public function directoryUrlIn(Locale $locale): string
    {
        return VisitSource::mark($this->urlIn($locale), VisitSource::DIRECTORY);
    }
}
