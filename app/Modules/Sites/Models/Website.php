<?php

declare(strict_types=1);

namespace App\Modules\Sites\Models;

use App\Enums\Locale;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Sites\Models\WebsiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A website of the workspace (plan §4.2). The editor changes its draft pages and
 * sections; publishing (P1-09) snapshots them.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property string $slug
 * @property string $preset_key
 * @property string $template_key
 * @property Locale $default_locale
 * @property list<string> $locales
 * @property WebsiteStatus $status
 * @property array<string, mixed>|null $theme
 * @property array<string, mixed>|null $settings
 * @property array<string, mixed>|null $seo
 * @property string|null $published_version_id
 * @property Carbon|null $published_at
 * @property string|null $suspended_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, WebsitePage> $pages
 */
#[Fillable(['name', 'slug', 'preset_key', 'template_key', 'default_locale', 'locales', 'theme', 'settings', 'seo'])]
class Website extends Model
{
    /** @use HasFactory<WebsiteFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids, SoftDeletes;

    /**
     * @return HasMany<WebsitePage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(WebsitePage::class)->orderBy('sort_order');
    }

    /**
     * The languages the website is shown in, its default first.
     *
     * @return list<Locale>
     */
    public function languages(): array
    {
        $others = array_values(array_filter(
            array_map(static fn (string $code): ?Locale => Locale::tryFrom($code), $this->locales),
            fn (?Locale $locale): bool => $locale !== null && $locale !== $this->default_locale,
        ));

        return [$this->default_locale, ...$others];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_locale' => Locale::class,
            'locales' => 'array',
            'status' => WebsiteStatus::class,
            'theme' => 'array',
            'settings' => 'array',
            'seo' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
