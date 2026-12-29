<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models;

use App\Enums\Locale;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Profile\Models\ProfessionalProfileFactory;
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
 * The workspace's professional profile: who the owner is, shown live on every
 * website (plan §4.3, D10). One per workspace in the MVP.
 *
 * The avatar's original upload stays on the private disk; only its re-encoded
 * conversions (EXIF stripped) are public (ADR-008). The CV, one PDF per language
 * (P2-18), stays on the private disk too, with no conversions: it is only streamed by
 * the download routes.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property string|null $headline
 * @property string|null $bio
 * @property string|null $location
 * @property string|null $public_email
 * @property string|null $public_phone
 * @property list<array{platform: string, url: string}>|null $social_links
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'headline', 'bio', 'location', 'public_email', 'public_phone', 'social_links'])]
class ProfessionalProfile extends Model implements HasMedia, TranslatedContent
{
    /** @use HasFactory<ProfessionalProfileFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, InteractsWithMedia;

    public const string AVATAR = 'avatar';

    public const string CV = 'cv';

    /** @var list<string> */
    public array $translatable = ['name', 'headline', 'bio', 'location'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::AVATAR)
            ->singleFile()
            ->useDisk((string) config('media.disks.originals'))
            ->storeConversionsOnDisk((string) config('media.disks.conversions'))
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        foreach (Locale::cases() as $locale) {
            $this->addMediaCollection(self::cvCollection($locale))
                ->singleFile()
                ->useDisk((string) config('media.disks.originals'))
                ->acceptsMimeTypes(['application/pdf']);
        }
    }

    /**
     * The media collection of the CV in the language, e.g. "cv_ar".
     */
    public static function cvCollection(Locale $locale): string
    {
        return self::CV.'_'.$locale->value;
    }

    /**
     * The CV uploaded for the language, or null.
     */
    public function cv(Locale $locale): ?Media
    {
        return $this->getFirstMedia(self::cvCollection($locale));
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('avatar')
            ->performOnCollections(self::AVATAR)
            ->nonQueued()
            ->format('webp')
            ->fit(Fit::Crop, 512, 512);

        $this->addMediaConversion('thumb')
            ->performOnCollections(self::AVATAR)
            ->nonQueued()
            ->format('webp')
            ->fit(Fit::Crop, 128, 128);
    }

    /**
     * The public URL of the avatar, square: "avatar" (512 px) or "thumb" (128 px).
     */
    public function avatarUrl(string $size = 'avatar'): ?string
    {
        return $this->getFirstMediaUrl(self::AVATAR, $size) ?: null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'social_links' => 'array',
        ];
    }
}
