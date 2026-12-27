<?php

declare(strict_types=1);

namespace App\Modules\Sites\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Sites\Models\PageSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A section in a page's draft (plan §5.7). Its type decides the fields, rules
 * and rendering; content holds one set of field values per locale.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $website_id
 * @property string $page_id
 * @property string $type
 * @property string $variant
 * @property int $schema_version
 * @property array<string, array<string, mixed>> $content values per locale: ['ar' => [...], 'en' => [...]]
 * @property array<string, mixed>|null $binding
 * @property array<string, mixed>|null $settings
 * @property bool $is_visible
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read WebsitePage $page
 */
#[Fillable(['type', 'variant', 'schema_version', 'content', 'binding', 'settings', 'is_visible', 'sort_order'])]
class PageSection extends Model
{
    /** @use HasFactory<PageSectionFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /**
     * @return BelongsTo<WebsitePage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(WebsitePage::class, 'page_id');
    }

    /**
     * The field values for one locale.
     *
     * @return array<string, mixed>
     */
    public function contentFor(string $locale): array
    {
        return $this->content[$locale] ?? [];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schema_version' => 'integer',
            'content' => 'array',
            'binding' => 'array',
            'settings' => 'array',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
