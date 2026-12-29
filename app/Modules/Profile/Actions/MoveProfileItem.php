<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\ProfileItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Moves an item of a profile list one place up or down, then renumbers the whole
 * list 1…n, so the order stays strict after deletions too.
 */
final class MoveProfileItem
{
    public function handle(Model&ProfileItem $item, bool $up): void
    {
        DB::transaction(static function () use ($item, $up): void {
            $ids = $item->newQuery()->orderBy('sort_order')->orderBy('created_at')->lockForUpdate()->pluck($item->getKeyName())->all();
            $from = array_search($item->getKey(), $ids, true);

            if ($from === false) {
                return;
            }

            $to = $up ? $from - 1 : $from + 1;

            if (! array_key_exists($to, $ids)) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $position => $id) {
                $item->newQuery()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        ProfileUpdated::dispatch((string) $item->getAttribute('workspace_id'));
    }
}
