<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\StarterServices;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Catalog\Models\Service;
use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes through the workspace scope, so another workspace's ids are unknown.
 */
final class EloquentStarterServices implements StarterServices
{
    public function __construct(private readonly CurrentWorkspace $current) {}

    public function save(array $names, array $ids = []): array
    {
        $workspace = $this->current->require();
        $names = array_values(array_filter(array_map(Translations::filled(...), $names), static fn (array $name): bool => $name !== []));

        $saved = DB::transaction(function () use ($names, $ids, $workspace): array {
            $existing = Service::query()->whereKey($ids)->get()->keyBy('id');
            $previous = array_values(array_filter($ids, static fn (string $id): bool => $existing->has($id)));
            $saved = [];

            foreach ($names as $position => $name) {
                $service = isset($previous[$position]) ? $existing[$previous[$position]] : new Service([
                    'price_type' => PriceType::OnRequest,
                    'currency' => in_array($workspace->currency, Service::CURRENCIES, true) ? $workspace->currency : Service::CURRENCIES[0],
                    'is_active' => true,
                    'sort_order' => (int) Service::query()->max('sort_order') + 1,
                ]);

                $service->replaceTranslations('name', $name);
                $service->save();
                $saved[] = $service->id;
            }

            Service::query()->whereKey(array_slice($previous, count($names)))->get()->each->delete();

            return $saved;
        });

        ServiceCatalogChanged::dispatch($workspace->id);

        return $saved;
    }

    public function names(array $ids): array
    {
        $services = Service::query()->whereKey($ids)->get()->keyBy('id');

        return array_values(array_map(
            static fn (string $id): array => array_map(strval(...), $services[$id]->getTranslations('name')),
            array_filter($ids, static fn (string $id): bool => $services->has($id)),
        ));
    }
}
