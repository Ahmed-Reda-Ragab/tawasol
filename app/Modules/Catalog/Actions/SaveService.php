<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Catalog\Exceptions\StorageLimitReached;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Support\Localization\Translations;
use App\Support\Media\ImageSize;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Creates a service at the end of the list, or updates one. The amount is typed
 * in major units ("1500.50") and stored in minor units (150050). The add-ons given
 * replace the service's: one with a known id is updated, the rest are new, and those
 * left out are deleted. A new image replaces the old one, within the plan's storage.
 */
final class SaveService
{
    private const int BYTES_PER_MB = 1024 * 1024;

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
        private readonly ImageSize $sizes,
    ) {}

    /**
     * @param  array<string, mixed>  $input  validated SaveServiceRequest data
     *
     * @throws StorageLimitReached
     */
    public function handle(Service $service, array $input, ?UploadedFile $image = null, bool $removeImage = false): Service
    {
        $this->ensureRoomFor($image);

        DB::transaction(function () use ($service, $input): void {
            $this->fill($service, $input);
            $this->saveAddons($service, array_values((array) ($input['addons'] ?? [])));
        });

        if ($image !== null) {
            $service->addMedia($image)
                ->usingName('image')
                ->usingFileName('file.'.($image->guessExtension() ?? 'img'))
                ->withCustomProperties($this->sizes->upright($image))
                ->toMediaCollection(Service::IMAGE);
        } elseif ($removeImage) {
            $service->clearMediaCollection(Service::IMAGE);
        }

        ServiceCatalogChanged::dispatch($service->workspace_id);

        return $service;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function fill(Service $service, array $input): void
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
            'delivery_days' => is_numeric($input['delivery_days'] ?? null) ? (int) $input['delivery_days'] : null,
            'is_active' => (bool) ($input['is_active'] ?? false),
        ]);

        if (! $service->exists) {
            $service->sort_order = (int) Service::query()->max('sort_order') + 1;
        }

        $service->save();
    }

    /**
     * @param  list<array{id?: string|null, name: array<string, string|null>, price: string|int|float}>  $rows
     */
    private function saveAddons(Service $service, array $rows): void
    {
        $existing = $service->addons()->get()->keyBy('id');
        $kept = [];

        foreach ($rows as $position => $row) {
            $addon = $existing->get((string) ($row['id'] ?? '')) ?? new ServiceAddon;
            $addon->replaceTranslations('name', Translations::filled($row['name']));
            $addon->fill(['price_amount' => (int) round((float) $row['price'] * 100), 'sort_order' => $position + 1]);
            $service->addons()->save($addon);
            $kept[] = $addon->id;
        }

        $service->addons()->whereKeyNot($kept)->delete();
        $service->unsetRelation('addons');
    }

    /**
     * @throws StorageLimitReached
     */
    private function ensureRoomFor(?UploadedFile $image): void
    {
        if ($image === null) {
            return;
        }

        $remaining = $this->entitlements->for($this->current->require())->remaining('storage.mb');

        if ($remaining !== null && (int) $image->getSize() > $remaining * self::BYTES_PER_MB) {
            throw StorageLimitReached::create();
        }
    }
}
