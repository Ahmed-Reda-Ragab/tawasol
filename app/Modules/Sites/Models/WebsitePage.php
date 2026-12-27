<?php

declare(strict_types=1);

namespace App\Modules\Sites\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Sites\Models\WebsitePageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One page of a website's draft. The MVP has a single "home" page (D9).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $website_id
 * @property string $key
 * @property array<string, string>|null $slug
 * @property array<string, string>|null $title
 * @property array<string, mixed>|null $seo
 * @property int $sort_order
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Website $website
 * @property-read Collection<int, PageSection> $sections
 */
#[Fillable(['key', 'slug', 'title', 'seo', 'sort_order', 'is_visible'])]
class WebsitePage extends Model
{
    /** @use HasFactory<WebsitePageFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public const string HOME = 'home';

    /**
     * @return BelongsTo<Website, $this>
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    /**
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'page_id')->orderBy('sort_order');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slug' => 'array',
            'title' => 'array',
            'seo' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }
}
