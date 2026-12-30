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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A website of the workspace (plan §4.2). The editor changes its draft pages and
 * sections; publishing (P1-09) snapshots them.
 *
 * Its image library (P1-26) keeps each original on the private disk and publishes
 * only re-encoded webp conversions, so EXIF data such as a GPS location never
 * leaves the server (ADR-008). Sections store an image as its media uuid. The disks
 * come from config/media.php; the conversions run in a queued job on the media
 * queue (P2-03), so an upload answers at once.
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
 * @property string|null $suspended_reason internal, never shown to the owner
 * @property string|null $suspended_message what the owner reads (Q6)
 * @property Carbon|null $suspended_at
 * @property WebsiteStatus|null $status_before_suspension
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, WebsitePage> $pages
 * @property-read Collection<int, WebsiteVersion> $versions
 * @property-read WebsiteVersion|null $publishedVersion
 */
#[Fillable(['name', 'slug', 'preset_key', 'template_key', 'default_locale', 'locales', 'theme', 'settings', 'seo'])]
class Website extends Model implements HasMedia
{
    /** @use HasFactory<WebsiteFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids, InteractsWithMedia, SoftDeletes;

    public const string LIBRARY = 'library';

    /**
     * The library's webp conversions and the width each one fits within, smallest first.
     *
     * @var array<string, int>
     */
    public const array IMAGE_WIDTHS = ['thumb' => 320, 'md' => 960, 'lg' => 1600];

    /**
     * The png conversions of the image chosen as the site icon (P2-10) and their square
     * size: the browser tab icon and the Apple touch icon. Only an image marked with the
     * FAVICON custom property gets them (UpdateWebsiteSeo marks it).
     *
     * @var array<string, int>
     */
    public const array FAVICON_SIZES = ['favicon-32' => 32, 'favicon-180' => 180];

    public const string FAVICON = 'favicon';

    /**
     * The image types the library accepts. No SVG: it can carry scripts.
     *
     * @var list<string>
     */
    public const array IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return HasMany<WebsitePage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(WebsitePage::class)->orderBy('sort_order');
    }

    /**
     * Every section of the website, across its pages. The editor's scoped route bindings
     * use it, so /websites/{website}/sections/{section} is a 404 for another website's section.
     *
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class);
    }

    /**
     * Every published version, newest first (P1-09).
     *
     * @return HasMany<WebsiteVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(WebsiteVersion::class)->orderByDesc('number');
    }

    /**
     * The version the public site serves while the website is published. Unpublishing
     * keeps it, so the dashboard can still say what was last online.
     *
     * @return BelongsTo<WebsiteVersion, $this>
     */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(WebsiteVersion::class, 'published_version_id');
    }

    /**
     * Whether visitors see the website now: published, with a version to serve.
     */
    public function isLive(): bool
    {
        return $this->status === WebsiteStatus::Published && $this->published_version_id !== null;
    }

    /**
     * The images uploaded to this website's library.
     *
     * @return MorphMany<Media, $this>
     */
    public function libraryImages(): MorphMany
    {
        return $this->media()->where('collection_name', self::LIBRARY);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::LIBRARY)
            ->useDisk((string) config('media.disks.originals'))
            ->storeConversionsOnDisk((string) config('media.disks.conversions'))
            ->acceptsMimeTypes(self::IMAGE_TYPES);
    }

    /**
     * Each conversion fits within its width without cropping or enlarging a smaller
     * image. spatie/image turns a photo upright from its EXIF orientation when it loads it.
     * They run in one queued job (media-library.queue_name); until it has run, the
     * owner sees the original through websites.media.show and visitors see nothing.
     * The image chosen as the site icon also gets FAVICON_SIZES: squares, cropped to fill.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::IMAGE_WIDTHS as $conversion => $width) {
            $this->addMediaConversion($conversion)
                ->performOnCollections(self::LIBRARY)
                ->queued()
                ->format('webp')
                ->fit(Fit::Max, $width);
        }

        if ($media?->getCustomProperty(self::FAVICON) !== true) {
            return;
        }

        foreach (self::FAVICON_SIZES as $conversion => $size) {
            $this->addMediaConversion($conversion)
                ->performOnCollections(self::LIBRARY)
                ->queued()
                ->format('png')
                ->fit(Fit::Crop, $size, $size);
        }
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
     * The owner's style for one theme (P1-08), as saved by the style panel: the overrides
     * Theme::withOverrides() takes. The theme column keeps one set per theme key, so
     * switching to another theme and back restores it. Empty when there is none.
     *
     * @return array<string, mixed>
     */
    public function styleFor(string $template): array
    {
        $style = $this->theme[$template] ?? null;

        return is_array($style) ? $style : [];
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
            'suspended_at' => 'datetime',
            'status_before_suspension' => WebsiteStatus::class,
        ];
    }
}
