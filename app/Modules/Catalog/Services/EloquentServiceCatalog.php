<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\DTOs\ServiceCard;
use App\Modules\Catalog\Models\Service;
use App\Support\Localization\LocalizedFormatter;

/**
 * A service without a name in the requested language is left out, so a website
 * never shows a service in another language.
 */
final class EloquentServiceCatalog implements ServiceCatalog
{
    public function active(Locale $locale, ?array $ids = null, ?int $limit = null): array
    {
        $format = new LocalizedFormatter($locale);
        $text = static fn (Service $service, string $field): ?string => ((string) $service->getTranslationWithoutFallback($field, $locale->value)) ?: null;

        $cards = Service::query()
            ->active()
            ->when($ids !== null, static fn ($query) => $query->whereKey($ids ?? []))
            ->ordered()
            ->get()
            ->filter(static fn (Service $service): bool => $text($service, 'name') !== null)
            ->map(static fn (Service $service): ServiceCard => new ServiceCard(
                id: $service->id,
                name: (string) $text($service, 'name'),
                summary: $text($service, 'summary'),
                description: $text($service, 'description'),
                price: $service->formattedPrice($format),
                amount: $service->formattedAmount($format),
                priceType: $service->price_type->value,
            ))
            ->values();

        return ($limit !== null ? $cards->take($limit) : $cards)->all();
    }

    public function names(Locale $locale, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Service::query()
            ->withTrashed()
            ->whereKey($ids)
            ->get()
            ->mapWithKeys(static function (Service $service) use ($locale): array {
                $names = array_filter(array_map(strval(...), $service->getTranslations('name')), static fn (string $name): bool => trim($name) !== '');

                return [$service->id => $names[$locale->value] ?? (reset($names) ?: '')];
            })
            ->filter(static fn (string $name): bool => $name !== '')
            ->all();
    }
}
