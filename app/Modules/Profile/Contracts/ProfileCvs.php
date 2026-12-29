<?php

declare(strict_types=1);

namespace App\Modules\Profile\Contracts;

use App\Enums\Locale;
use App\Modules\Profile\DTOs\CvFile;

/**
 * The CVs of the current workspace's profile (P2-18), one PDF per language, for other
 * modules: the editor asks which languages have one, the public site streams the file.
 */
interface ProfileCvs
{
    /**
     * The languages the profile has a CV in, in Locale order.
     *
     * @return list<Locale>
     */
    public function locales(): array;

    /**
     * The CV in exactly this language, or null when there is none.
     */
    public function find(Locale $locale): ?CvFile;
}
