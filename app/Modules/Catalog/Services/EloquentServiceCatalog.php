<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\DTOs\RequestedPackage;
use App\Modules\Catalog\DTOs\ServiceAddonCard;
use App\Modules\Catalog\DTOs\ServiceCard;
use App\Modules\Catalog\DTOs\ServiceImage;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Media\ImageRenditions;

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
            ->with(['addons', 'media'])
            ->get()
            ->filter(static fn (Service $service): bool => $text($service, 'name') !== null)
            ->map(fn (Service $service): ServiceCard => new ServiceCard(
                id: $service->id,
                name: (string) $text($service, 'name'),
                summary: $text($service, 'summary'),
                description: $text($service, 'description'),
                price: $service->formattedPrice($format),
                amount: $service->formattedAmount($format),
                priceType: $service->price_type->value,
                features: Service::lines($text($service, 'features')),
                deliveryDays: $service->delivery_days,
                addons: $this->addons($service, $format),
                image: $this->image($service),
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
                return [$service->id => self::nameOf($service, $locale)];
            })
            ->filter(static fn (string $name): bool => $name !== '')
            ->all();
    }

    public function requested(Locale $locale, string $serviceId, array $addonIds = []): ?RequestedPackage
    {
        $service = Service::query()->withTrashed()->with('addons')->find($serviceId);

        if ($service === null) {
            return null;
        }

        return new RequestedPackage(
            self::nameOf($service, $locale),
            $service->price_type->value,
            $service->price_type->hasAmount() ? $service->price_amount : null,
            $service->currency,
            $service->addons
                ->filter(static fn (ServiceAddon $addon): bool => in_array($addon->id, $addonIds, true))
                ->map(static fn (ServiceAddon $addon): array => ['name' => self::nameOf($addon, $locale), 'amount' => $addon->price_amount])
                ->values()
                ->all(),
        );
    }

    /**
     * The add-ons named in the page language, in the owner's order.
     *
     * @return list<ServiceAddonCard>
     */
    private function addons(Service $service, LocalizedFormatter $format): array
    {
        $cards = [];

        foreach ($service->addons as $addon) {
            $name = (string) $addon->getTranslationWithoutFallback('name', $format->locale()->value);

            if ($name !== '') {
                $cards[] = new ServiceAddonCard($addon->id, $name, $format->money($addon->price_amount, $service->currency));
            }
        }

        return $cards;
    }

    private function image(Service $service): ?ServiceImage
    {
        $image = ImageRenditions::of($service->getFirstMedia(Service::IMAGE), Service::IMAGE_WIDTHS);

        return $image === null ? null : new ServiceImage($image->src, $image->srcset, $image->width, $image->height);
    }

    /**
     * The name in the language, else the first one written.
     */
    private static function nameOf(Service|ServiceAddon $model, Locale $locale): string
    {
        $names = array_filter(array_map(strval(...), $model->getTranslations('name')), static fn (string $name): bool => trim($name) !== '');

        return $names[$locale->value] ?? (reset($names) ?: '');
    }
}
