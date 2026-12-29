<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

use App\Enums\Locale;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * A CV PDF on its (private) disk, with the profile name in the CV's language, so a
 * download can be given a readable file name.
 */
final readonly class CvFile
{
    public function __construct(
        public Locale $locale,
        public string $disk,
        public string $path,
        public int $size,
        public string $ownerName,
        public ?CarbonInterface $uploadedAt = null,
    ) {}

    /**
     * A safe file name for the download: "{name}-cv-{locale}.pdf" with the name in
     * ASCII, or "cv-{locale}.pdf" when nothing of the name is left.
     */
    public function downloadName(): string
    {
        $name = Str::limit(Str::slug($this->ownerName), 60, '');

        return ($name !== '' ? rtrim($name, '-').'-' : '').'cv-'.$this->locale->value.'.pdf';
    }
}
