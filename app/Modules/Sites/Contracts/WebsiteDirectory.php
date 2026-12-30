<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

/**
 * Names of the current workspace's websites and sections, for other modules
 * (the leads inbox and the new-lead alerts). Read-only.
 */
interface WebsiteDirectory
{
    /**
     * The names of the websites with these ids, deleted websites included, so
     * a lead still says where it came from. Unknown ids are left out.
     *
     * @param  list<string>  $ids
     * @return array<string, string> website id => name
     */
    public function names(array $ids): array;

    /**
     * The preset each website (deleted ones left out) was made from, the oldest first.
     *
     * @return array<string, string> website id => preset key
     */
    public function presets(): array;

    /**
     * The section as the editor names it ("Contact" or "Contact: Write to us"),
     * in the dashboard language; null when the section no longer exists.
     */
    public function sectionName(string $sectionId): ?string;
}
