<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Enums\PriceType;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Localization\TranslatedContent;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Catalog\Models\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A service the owner offers. Shown live by the Services section of every
 * website (plan §5.3, §7.1) and referenced by leads from Phase 1.
 * As a package (S25) it may list what is included, one item per line in each language, say
 * how many days it takes, offer add-ons for a price, and carry one image.
 *
 * The image's original stays on the private disk and only its re-encoded webp conversions
 * are public, so EXIF data never leaves the server (ADR-008).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property string|null $summary
 * @property string|null $description
 * @property string|null $features what is included, one item per line
 * @property PriceType $price_type
 * @property int|null $price_amount minor units (piasters, cents)
 * @property string $currency ISO 4217
 * @property int|null $delivery_days
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, ServiceAddon> $addons
 */
#[Fillable(['name', 'summary', 'description', 'features', 'price_type', 'price_amount', 'currency', 'delivery_days', 'is_active', 'sort_order'])]
class Service extends Model implements HasMedia, TranslatedContent
{
    /** @use HasFactory<ServiceFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, InteractsWithMedia, SoftDeletes;

    /** Currencies a price can be in; the workspace currency is the default. */
    public const array CURRENCIES = ['EGP', 'USD', 'EUR', 'SAR', 'AED', 'GBP'];

    public const int MAX_FEATURES = 12;

    public const int FEATURE_MAX_LENGTH = 160;

    public const int MAX_ADDONS = 10;

    public const string IMAGE = 'image';

    /**
     * The webp conversions and the width each one fits within, smallest first.
     *
     * @var array<string, int>
     */
    public const array IMAGE_WIDTHS = ['thumb' => 320, 'md' => 960];

    /** @var list<string> */
    public array $translatable = ['name', 'summary', 'description', 'features'];

    /**
     * The items of a list written one per line, without blank lines.
     *
     * @return list<string>
     */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/u', (string) $text) ?: []), static fn (string $line): bool => $line !== ''));
    }

    /**
     * @return HasMany<ServiceAddon, $this>
     */
    public function addons(): HasMany
    {
        return $this->hasMany(ServiceAddon::class)->orderBy('sort_order')->orderBy('id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGE)
            ->singleFile()
            ->useDisk('local')
            ->storeConversionsOnDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::IMAGE_WIDTHS as $conversion => $width) {
            $this->addMediaConversion($conversion)
                ->performOnCollections(self::IMAGE)
                ->nonQueued()
                ->format('webp')
                ->fit(Fit::Max, $width);
        }
    }

    /**
     * The price as visitors read it, in the formatter's language, or null when it is hidden.
     */
    public function formattedPrice(?LocalizedFormatter $format = null): ?string
    {
        $format ??= LocalizedFormatter::current();
        $amount = $this->formattedAmount($format);
        $language = $format->locale()->value;

        return match ($this->price_type) {
            PriceType::Fixed => $amount,
            PriceType::StartingAt => __('services.price.starting_at', ['amount' => $amount], $language),
            PriceType::Hourly => __('services.price.hourly', ['amount' => $amount], $language),
            PriceType::OnRequest => __('services.price.on_request', [], $language),
            PriceType::Hidden => null,
        };
    }

    /**
     * The amount alone in the formatter's language ("EGP 1,500.00"), or null when the price type shows none.
     */
    public function formattedAmount(?LocalizedFormatter $format = null): ?string
    {
        if (! $this->price_type->hasAmount() || $this->price_amount === null) {
            return null;
        }

        return ($format ?? LocalizedFormatter::current())->money($this->price_amount, $this->currency);
    }

    /**
     * In the owner's order, oldest first among equals.
     *
     * @param  Builder<self>  $query
     */
    protected function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('created_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    protected function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_type' => PriceType::class,
            'price_amount' => 'integer',
            'delivery_days' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
