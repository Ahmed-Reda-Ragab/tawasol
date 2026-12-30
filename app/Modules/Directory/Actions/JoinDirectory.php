<?php

declare(strict_types=1);

namespace App\Modules\Directory\Actions;

use App\Modules\Directory\DTOs\DirectoryChoice;
use App\Modules\Directory\Exceptions\RemovedFromDirectory;
use App\Modules\Directory\Models\DirectoryListing;

/**
 * The owner puts a website of the current workspace in the directory, or changes its category
 * or place. The caller checked that the website belongs to the workspace.
 */
final class JoinDirectory
{
    public function __construct(private readonly RefreshListing $refresh) {}

    /**
     * @throws RemovedFromDirectory
     */
    public function handle(string $websiteId, DirectoryChoice $choice): DirectoryListing
    {
        $listing = DirectoryListing::query()->where('website_id', $websiteId)->first()
            ?? new DirectoryListing(['website_id' => $websiteId, 'listed_at' => now()]);

        if ($listing->isRemoved()) {
            throw RemovedFromDirectory::create();
        }

        $listing->revision ??= 1;
        $listing->fill([
            'category' => $choice->category,
            'governorate' => $choice->governorate,
            'works_online' => $choice->worksOnline,
        ])->save();

        $this->refresh->handle($listing);

        return $listing;
    }
}
