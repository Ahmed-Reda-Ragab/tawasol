<?php

declare(strict_types=1);

namespace App\Modules\Directory\Services;

use App\Modules\Directory\Contracts\DirectoryPages;
use App\Modules\Directory\DTOs\DirectoryPage;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Sites\Contracts\LiveWebsites;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Finds listings across workspaces: public code, so it only ever returns websites that are in
 * the directory and live at this moment. Liveness is asked of the Sites module on every
 * request, so unpublishing, suspending or deleting takes a website out at once.
 */
final class DirectorySearch implements DirectoryPages
{
    public function __construct(
        private readonly LiveWebsites $websites,
        private readonly DirectoryCatalog $catalog,
    ) {}

    /**
     * Fuller profiles first, then the newest. Every word must match.
     *
     * @return LengthAwarePaginator<int, DirectoryListing>
     */
    public function search(string $search, ?string $category, ?string $governorate, bool $online, int $page): LengthAwarePaginator
    {
        $query = $this->listed()
            ->when($category !== null, static fn (Builder $listings): Builder => $listings->where('category', $category))
            ->when($governorate !== null, static fn (Builder $listings): Builder => $listings->where('governorate', $governorate))
            ->when($online, static fn (Builder $listings): Builder => $listings->where('works_online', true));

        foreach (SearchText::words($search) as $word) {
            $query->where('search_text', 'like', '%'.$word.'%');
        }

        $live = $this->live($query->orderByDesc('score')->orderByDesc('listed_at')->orderByDesc('id')->pluck('website_id')->all());
        $perPage = (int) config('directory.per_page', 12);
        $ids = array_slice($live, ($page - 1) * $perPage, $perPage);
        $listings = $this->listed()->whereIn('website_id', $ids)->get()->keyBy('website_id');
        $items = array_values(array_filter(array_map(static fn (string $id): ?DirectoryListing => $listings->get($id), $ids)));

        return new LengthAwarePaginator($items, count($live), $perPage, $page);
    }

    /**
     * Live listings of a category that can serve the governorate: there, or online. Fuller first.
     *
     * @return list<DirectoryListing>
     */
    public function available(string $category, ?string $governorate, int $limit): array
    {
        $listings = $this->listed()
            ->where('category', $category)
            ->when($governorate !== null, static fn (Builder $listings): Builder => $listings
                ->where(static fn (Builder $place): Builder => $place->where('governorate', $governorate)->orWhere('works_online', true)))
            ->orderByDesc('score')
            ->orderByDesc('listed_at')
            ->orderByDesc('id')
            ->get();
        $live = array_flip($this->live($listings->pluck('website_id')->all()));

        return array_values($listings->filter(static fn (DirectoryListing $listing): bool => isset($live[$listing->website_id]))->take($limit)->all());
    }

    /**
     * How many live listings each category has, and each governorate within it.
     *
     * @return array<string, array{total: int, governorates: array<string, int>}>
     */
    public function counts(): array
    {
        $listings = $this->listed()->get(['website_id', 'category', 'governorate']);
        $live = array_flip($this->live($listings->pluck('website_id')->all()));
        $counts = [];

        foreach ($listings as $listing) {
            if (! isset($live[$listing->website_id])) {
                continue;
            }

            $counts[$listing->category] ??= ['total' => 0, 'governorates' => []];
            $counts[$listing->category]['total']++;

            if ($listing->governorate !== null) {
                $counts[$listing->category]['governorates'][$listing->governorate] = ($counts[$listing->category]['governorates'][$listing->governorate] ?? 0) + 1;
            }
        }

        return $counts;
    }

    public function indexable(): array
    {
        $minimum = (int) config('directory.min_indexable', 3);
        $counts = $this->counts();
        $pages = [new DirectoryPage(route('explore.index'), array_sum(array_column($counts, 'total')))];

        foreach ($this->catalog->categoryKeys() as $category) {
            $pages[] = new DirectoryPage(route('explore.index', ['category' => $category]), $counts[$category]['total'] ?? 0);

            foreach ($counts[$category]['governorates'] ?? [] as $governorate => $count) {
                $pages[] = new DirectoryPage(route('explore.index', ['category' => $category, 'governorate' => $governorate]), $count);
            }
        }

        return array_values(array_filter($pages, static fn (DirectoryPage $page): bool => $page->count >= $minimum));
    }

    /**
     * @return Builder<DirectoryListing>
     */
    private function listed(): Builder
    {
        return DirectoryListing::withoutWorkspaceScope()
            ->whereNull('removed_at')
            ->when(app()->isProduction(), static fn (Builder $listings): Builder => $listings->where('is_demo', false));
    }

    /**
     * @param  array<array-key, mixed>  $websiteIds
     * @return list<string>
     */
    private function live(array $websiteIds): array
    {
        return $this->websites->liveAmong(array_values(array_filter($websiteIds, is_string(...))));
    }
}
