<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Catalog\Models\Service;
use App\Support\Localization\Translations;

/**
 * Creates a service at the end of the list, or updates one. The amount is typed
 * in major units ("1500.50") and stored in minor units (150050).
 */
final class SaveService
{
    /**
     * @param  array<string, mixed>  $input  validated SaveServiceRequest data
     */
    public function handle(Service $service, array $input): Service
    {
        foreach ($service->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $service->replaceTranslations($field, Translations::filled($values));
        }

        $type = PriceType::from((string) $input['price_type']);
        $amount = $input['price_amount'] ?? null;

        $service->fill([
            'price_type' => $type,
            'price_amount' => $type->hasAmount() && is_numeric($amount) ? (int) round((float) $amount * 100) : null,
            'currency' => $input['currency'],
            'is_active' => (bool) ($input['is_active'] ?? false),
        ]);

        if (! $service->exists) {
            $service->sort_order = (int) Service::query()->max('sort_order') + 1;
        }

        $service->save();

        ServiceCatalogChanged::dispatch($service->workspace_id);

        return $service;
    }
}
