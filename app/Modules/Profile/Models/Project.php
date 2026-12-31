<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

use App\Modules\Profile\Models\Concerns\IsProfileItem;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Profile\Models\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A project the owner worked on (plan §4.3, P2-02), shown live by the Projects
 * section. It has a cover and up to six more images.
 *
 * It can be told as a case study (S28): the client's field, the problem, the solution, the tools
 * (a line of names between commas) and the result. A category lets visitors filter the
 * projects, and featured ones come first.
 *
 * Like the profile photo, each original stays on the private disk and only its
 * re-encoded webp conversions are public, so EXIF data such as a GPS location
 * never leaves the server (ADR-008).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $title
 * @property string|null $summary
 * @property string|null $role
 * @property string|null $category
 * @property string|null $client_industry
 * @property string|null $problem
 * @property string|null $solution
 * @property string|null $tools
 * @property string|null $result
 * @property string|null $link
 * @property int|null $year
 * @property bool $is_featured
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'summary', 'role', 'category', 'client_industry', 'problem', 'solution', 'tools', 'result', 'link', 'year', 'is_featured', 'sort_order'])]
class Project extends Model implements HasMedia, ProfileItem, TranslatedContent
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, InteractsWithMedia, IsProfileItem;

    public const string COVER = 'cover';

    public const string IMAGES = 'images';

    public const int MAX_IMAGES = 6;

    /**
     * The webp conversions and the width each one fits within, smallest first
     * (the same sizes as a website's library).
     *
     * @var array<string, int>
     */
    public const array IMAGE_WIDTHS = ['thumb' => 320, 'md' => 960, 'lg' => 1600];

    /**
     * The image types a project accepts. No SVG: it can carry scripts.
     *
     * @var list<string>
     */
    public const array IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @var list<string> */
    public array $translatable = ['title', 'summary', 'role', 'category', 'client_industry', 'problem', 'solution', 'tools', 'result'];

    public function listTitle(): string
    {
        return $this->textInAnyLanguage('title');
    }

    public function listDetail(): ?string
    {
        return implode(' · ', array_filter([$this->year === null ? null : (string) $this->year, $this->textInAnyLanguage('role')])) ?: null;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER)
            ->singleFile()
            ->useDisk('local')
            ->storeConversionsOnDisk('public')
            ->acceptsMimeTypes(self::IMAGE_TYPES);

        $this->addMediaCollection(self::IMAGES)
            ->useDisk('local')
            ->storeConversionsOnDisk('public')
            ->acceptsMimeTypes(self::IMAGE_TYPES);
    }

    /**
     * Each conversion fits within its width without cropping or enlarging a smaller image.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::IMAGE_WIDTHS as $conversion => $width) {
            $this->addMediaConversion($conversion)
                ->performOnCollections(self::COVER, self::IMAGES)
                ->nonQueued()
                ->format('webp')
                ->fit(Fit::Max, $width);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
