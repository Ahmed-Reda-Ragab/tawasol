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
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A service the owner offers. Shown live by the Services section of every
 * website (plan §5.3, §7.1) and referenced by leads from Phase 1.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property string|null $summary
 * @property string|null $description
 * @property PriceType $price_type
 * @property int|null $price_amount minor units (piasters, cents)
 * @property string $currency ISO 4217
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'summary', 'description', 'price_type', 'price_amount', 'currency', 'is_active', 'sort_order'])]
class Service extends Model implements TranslatedContent
{
    /** @use HasFactory<ServiceFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids, SoftDeletes;

    /** Currencies a price can be in; the workspace currency is the default. */
    public const array CURRENCIES = ['EGP', 'USD', 'EUR', 'SAR', 'AED', 'GBP'];

    /** @var list<string> */
    public array $translatable = ['name', 'summary', 'description'];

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
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
