<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\DTOs\ServiceAddonCard;
use App\Modules\Catalog\DTOs\ServiceCard;
use App\Modules\Catalog\DTOs\ServiceImage;
use App\Modules\Sites\DTOs\Fields\ServicesField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use Illuminate\Support\Str;

/**
 * Prices of the owner's services, read live from the catalog (P2-05), as cards or a table.
 *
 * The owner picks which services to show (none picked: the first DEFAULT_LIMIT services
 * with a price) and may highlight one of them with a badge ("Most popular" by default). A
 * service whose price is hidden is never shown. A plan lists what the service includes (S25);
 * until the owner writes that, the lines of its description, as before.
 */
final class PricingSection extends AbstractSectionType
{
    public const int DEFAULT_LIMIT = 6;

    public const int MAX_FEATURES = 8;

    public const int FEATURE_MAX_LENGTH = 160;

    public function __construct(private readonly ServiceCatalog $catalog) {}

    public function key(): string
    {
        return 'pricing';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::CatalogBound;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            new ServicesField('services', 'sections.fields.pricing_services', hint: 'sections.hints.pricing_services', pricedOnly: true),
            new ServicesField('highlighted', 'sections.fields.pricing_highlighted', hint: 'sections.hints.pricing_highlighted', multiple: false, pricedOnly: true),
            new TextField('badge', 'sections.fields.pricing_badge', hint: 'sections.hints.pricing_badge', maxLength: 30),
        ];
    }

    public function variants(): array
    {
        return ['cards', 'table'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.pricing.title', [], $locale->value),
            'intro' => __('sections.defaults.pricing.intro', [], $locale->value),
            'services' => [],
            'highlighted' => null,
            'badge' => __('sections.defaults.pricing.badge', [], $locale->value),
        ];
    }

    public function defaultBinding(): array
    {
        return ['source' => 'catalog.services'];
    }

    /**
     * The picked services that are active and show a price, in the owner's order, each with
     * its price in parts and its features; the highlighted one is marked when it is shown.
     *
     * @return array{plans: list<array{id: string, name: string, summary: string|null, features: list<string>, delivery: string|null, addons: list<ServiceAddonCard>, image: ServiceImage|null, price: string, amount: string|null, basis: string, highlighted: bool}>, badge: string}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $picked = ServicesField::ids($content['services'] ?? null);
        $highlighted = $content['highlighted'] ?? null;
        $cards = array_values(array_filter(
            $this->catalog->active($site->locale, $picked === [] ? null : $picked),
            static fn (ServiceCard $card): bool => $card->price !== null,
        ));

        $plans = array_map(fn (ServiceCard $card): array => [
            'id' => $card->id,
            'name' => $card->name,
            'summary' => $card->summary,
            'features' => $card->features !== [] ? $card->features : $this->features($card->description),
            'delivery' => $card->deliveryDays !== null ? trans_choice('site.pricing.delivery', $card->deliveryDays, ['count' => $card->deliveryDays], $site->locale->value) : null,
            'addons' => $card->addons,
            'image' => $card->image,
            'price' => (string) $card->price,
            'amount' => $card->amount,
            'basis' => $card->priceType,
            'highlighted' => $card->id === $highlighted,
        ], array_slice($cards, 0, $picked === [] ? self::DEFAULT_LIMIT : ServicesField::MAX_ITEMS));

        $badge = is_string($content['badge'] ?? null) ? trim($content['badge']) : '';

        return [
            'plans' => $plans,
            'badge' => $badge !== '' ? $badge : (string) __('site.pricing.popular', [], $site->locale->value),
        ];
    }

    /**
     * The description's non-empty lines, without a leading bullet, at most MAX_FEATURES.
     *
     * @return list<string>
     */
    private function features(?string $description): array
    {
        $features = [];

        foreach (preg_split('/\R/u', (string) $description) ?: [] as $line) {
            $line = trim((string) preg_replace('/^\s*(?:[•·▪●]\s*|[-*–—]\s+|\d+[.)]\s+)/u', '', $line));

            if ($line !== '') {
                $features[] = Str::limit($line, self::FEATURE_MAX_LENGTH);
            }
        }

        return array_slice($features, 0, self::MAX_FEATURES);
    }
}
