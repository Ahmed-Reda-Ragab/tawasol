<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionHistory;
use App\Modules\Sites\Services\SectionOrder;
use Illuminate\Support\Facades\DB;

/**
 * Moves a section one place up or down its page by swapping it with its neighbour
 * (buttons instead of drag-and-drop, D15). At either end nothing moves. The editor can
 * undo a move (SectionHistory).
 */
final class MoveSection
{
    public function __construct(
        private readonly SectionOrder $order,
        private readonly SectionHistory $history,
    ) {}

    /**
     * @return bool whether the section moved
     */
    public function handle(PageSection $section, bool $up): bool
    {
        return DB::transaction(function () use ($section, $up): bool {
            $ids = $this->order->ids($section->page_id);
            $before = $ids;
            $from = array_search($section->id, $ids, true);
            $to = $from === false ? null : ($up ? $from - 1 : $from + 1);
            $moved = $to !== null && array_key_exists($to, $ids);

            if ($moved) {
                [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
                $this->history->rememberMove($section, $before);
            }

            $this->order->save($ids);
            $section->refresh();

            return $moved;
        });
    }
}
