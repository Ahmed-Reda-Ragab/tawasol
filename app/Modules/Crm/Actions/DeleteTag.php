<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\Tag;
use App\Modules\Crm\Models\Taggable;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a tag and takes it off every contact and lead (P3-07). The records
 * themselves are untouched.
 */
final class DeleteTag
{
    public function handle(Tag $tag): void
    {
        DB::transaction(static function () use ($tag): void {
            Taggable::query()->where('tag_id', $tag->id)->delete();
            $tag->delete();
        });
    }
}
