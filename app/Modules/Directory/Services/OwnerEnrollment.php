<?php

declare(strict_types=1);

namespace App\Modules\Directory\Services;

use App\Modules\Directory\Actions\JoinDirectory;
use App\Modules\Directory\Contracts\DirectoryEnrollment;
use App\Modules\Directory\DTOs\DirectoryChoice;
use App\Modules\Directory\Exceptions\RemovedFromDirectory;
use App\Modules\Directory\Models\DirectoryListing;

final class OwnerEnrollment implements DirectoryEnrollment
{
    public function __construct(
        private readonly DirectoryCatalog $catalog,
        private readonly JoinDirectory $join,
    ) {}

    public function categories(): array
    {
        return $this->catalog->categories();
    }

    public function governorates(): array
    {
        return $this->catalog->governorates();
    }

    public function suggestedCategory(string $presetKey): ?string
    {
        return $this->catalog->suggestedFor($presetKey);
    }

    public function choiceFor(string $websiteId): ?DirectoryChoice
    {
        $listing = DirectoryListing::query()->where('website_id', $websiteId)->first();

        return $listing === null ? null : new DirectoryChoice($listing->category, $listing->governorate, $listing->works_online);
    }

    public function join(string $websiteId, DirectoryChoice $choice): bool
    {
        try {
            $this->join->handle($websiteId, $choice);
        } catch (RemovedFromDirectory) {
            return false;
        }

        return true;
    }
}
