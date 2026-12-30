<?php

declare(strict_types=1);

namespace App\Modules\Directory\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Directory\Models\DirectoryListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A website its owner put in the professionals directory. The row is the consent; whether
 * visitors see it also depends on the website being live (Sites\Contracts\LiveWebsites) and
 * on staff not having removed it.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $website_id
 * @property string $category
 * @property string|null $governorate
 * @property bool $works_online
 * @property string|null $search_text
 * @property int $score how complete the profile is; fuller ones come first
 * @property int $revision moves when the card's content may have changed; its cache is keyed by it
 * @property bool $is_demo a demo account's website, never shown in production
 * @property Carbon $listed_at
 * @property Carbon|null $removed_at
 * @property string|null $removed_reason internal, never shown to the owner
 */
#[Fillable(['website_id', 'category', 'governorate', 'works_online', 'listed_at'])]
class DirectoryListing extends Model
{
    /** @use HasFactory<DirectoryListingFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public function isRemoved(): bool
    {
        return $this->removed_at !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'works_online' => 'boolean',
            'score' => 'integer',
            'revision' => 'integer',
            'is_demo' => 'boolean',
            'listed_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }
}
