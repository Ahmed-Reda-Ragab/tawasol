<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\ProfileItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Deletes an item of a profile list (a project with its images) and renumbers the
 * rest 1…n. Websites that picked it simply stop showing it.
 */
final class DeleteProfileItem
{
    public function handle(Model&ProfileItem $item): void
    {
        $workspaceId = (string) $item->getAttribute('workspace_id');

        DB::transaction(static function () use ($item): void {
            $item->delete();

            $ids = $item->newQuery()->orderBy('sort_order')->orderBy('created_at')->lockForUpdate()->pluck($item->getKeyName())->all();

            foreach ($ids as $position => $id) {
                $item->newQuery()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        ProfileUpdated::dispatch($workspaceId);
    }
}
