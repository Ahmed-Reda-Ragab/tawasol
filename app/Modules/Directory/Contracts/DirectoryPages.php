<?php

declare(strict_types=1);

namespace App\Modules\Directory\Contracts;

use App\Modules\Directory\DTOs\DirectoryPage;

/**
 * The directory's pages for the app's sitemap.
 */
interface DirectoryPages
{
    /**
     * The pages with at least directory.min_indexable professionals: the directory itself,
     * its categories, and each category's governorates.
     *
     * @return list<DirectoryPage>
     */
    public function indexable(): array;
}
