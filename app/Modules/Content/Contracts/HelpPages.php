<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

/**
 * The help center's addresses, for the app's sitemap.
 */
interface HelpPages
{
    /**
     * The help center and each of its articles.
     *
     * @return list<string>
     */
    public function urls(): array;
}
