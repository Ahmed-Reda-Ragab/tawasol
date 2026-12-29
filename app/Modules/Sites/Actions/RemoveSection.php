<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionHistory;
use App\Modules\Sites\Services\SectionOrder;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a section and closes the gap it leaves in its page's order. The section is
 * remembered as it was, so the editor can put it back (SectionHistory).
 */
final class RemoveSection
{
    public function __construct(
        private readonly SectionOrder $order,
        private readonly SectionHistory $history,
    ) {}

    public function handle(PageSection $section): void
    {
        DB::transaction(function () use ($section): void {
            $ids = $this->order->ids($section->page_id);

            $this->history->rememberRemoval($section, $ids);
            $section->delete();

            $this->order->save(array_values(array_filter($ids, static fn (string $id): bool => $id !== $section->id)));
        });
    }
}
