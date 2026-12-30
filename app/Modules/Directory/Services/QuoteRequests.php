<?php

declare(strict_types=1);

namespace App\Modules\Directory\Services;

use App\Modules\Directory\Models\DirectoryListing;

/**
 * Which fields take quote requests, and which professionals a visitor can pick in one: enough
 * of them to choose from, and never a field where the request itself could be health data.
 */
final class QuoteRequests
{
    private const int CANDIDATES = 24;

    public function __construct(
        private readonly DirectorySearch $directory,
        private readonly DirectoryCatalog $catalog,
    ) {}

    public static function maxChoices(): int
    {
        return (int) config('directory.quotes.max_choices', 3);
    }

    /**
     * @param  array<string, array{total: int, governorates: array<string, int>}>|null  $counts  DirectorySearch::counts(), when already read
     * @return array<string, string> category key => name
     */
    public function categories(?array $counts = null): array
    {
        $counts ??= $this->directory->counts();
        $closed = (array) config('directory.quotes.closed_categories', []);

        return array_filter(
            $this->catalog->categories(),
            static fn (string $key): bool => ! in_array($key, $closed, true)
                && ($counts[$key]['total'] ?? 0) >= (int) config('directory.quotes.min_professionals', 3),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Those in the governorate or working online; everyone in the field without a governorate.
     *
     * @return list<DirectoryListing>
     */
    public function candidates(string $category, ?string $governorate): array
    {
        return $this->directory->available($category, $governorate, self::CANDIDATES);
    }
}
