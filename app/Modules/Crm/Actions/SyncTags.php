<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sets the tags on a lead or a contact (P3-07): the chosen ones stay or are
 * added, the others come off. A new tag name typed in the same form is added
 * too, reusing the workspace's tag of that name (any case) when there is one.
 */
final class SyncTags
{
    public function __construct(private readonly SaveTag $saveTag) {}

    /**
     * @param  list<string>  $tagIds  tags of the current workspace
     */
    public function handle(Contact|Lead $record, array $tagIds, ?string $newTagName = null): void
    {
        DB::transaction(function () use ($record, $tagIds, $newTagName): void {
            $newTagName = $newTagName !== null ? Str::squish($newTagName) : '';

            if ($newTagName !== '') {
                $existing = Tag::query()->get()->first(
                    static fn (Tag $tag): bool => mb_strtolower($tag->name) === mb_strtolower($newTagName),
                );

                $tagIds[] = ($existing ?? $this->saveTag->handle($newTagName))->id;
            }

            $record->tags()->sync(array_values(array_unique($tagIds)));
        });
    }
}
