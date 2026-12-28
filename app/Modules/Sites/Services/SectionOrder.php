<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Models\PageSection;

/**
 * The order of a page's sections. Every write renumbers the page 10, 20, 30…
 * (the steps CreateWebsite starts with), so sort_order never has gaps or ties.
 *
 * Call it inside the writing action's transaction: ids() locks the page's rows.
 */
final class SectionOrder
{
    public const int STEP = 10;

    /**
     * The page's section ids in their current order, locked for the transaction.
     *
     * @return list<string>
     */
    public function ids(string $pageId): array
    {
        return array_values(PageSection::query()
            ->where('page_id', $pageId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->all());
    }

    /**
     * Stores the given order as 10, 20, 30…, writing only the rows that change.
     *
     * @param  list<string>  $ids
     */
    public function save(array $ids): void
    {
        $current = PageSection::query()->whereKey($ids)->pluck('sort_order', 'id');

        foreach ($ids as $index => $id) {
            $position = ($index + 1) * self::STEP;

            if ((int) $current->get($id) !== $position) {
                PageSection::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        }
    }

    /**
     * The ids with $id placed right after $after, or at the end when $after is null or not in the list.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public function insertAfter(array $ids, string $id, ?string $after): array
    {
        $ids = array_values(array_filter($ids, static fn (string $existing): bool => $existing !== $id));
        $index = $after === null ? false : array_search($after, $ids, true);

        if ($index === false) {
            return [...$ids, $id];
        }

        array_splice($ids, $index + 1, 0, [$id]);

        return $ids;
    }
}
