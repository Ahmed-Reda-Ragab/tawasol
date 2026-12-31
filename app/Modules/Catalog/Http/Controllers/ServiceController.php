<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\DeleteService;
use App\Modules\Catalog\Actions\SaveService;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Exceptions\StorageLimitReached;
use App\Modules\Catalog\Http\Requests\SaveServiceRequest;
use App\Modules\Catalog\Models\Service;
use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The services catalog: list, add, edit, pause and delete.
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Service::class);

        $services = Service::query()->ordered()->get();

        // A language counts as "in use" once any service has a name in it; services
        // missing a language in use get a badge.
        $localesInUse = array_values(array_filter(
            Locale::cases(),
            static fn (Locale $locale): bool => $services->contains(static fn (Service $service): bool => $service->hasTranslation('name', $locale->value)),
        ));

        return view('services.index', [
            'services' => $services,
            'localesInUse' => count($localesInUse) > 1 ? $localesInUse : [],
        ]);
    }

    public function create(CurrentWorkspace $current): View
    {
        Gate::authorize('create', Service::class);

        $workspace = $current->require();
        $service = new Service([
            'price_type' => PriceType::Fixed,
            'currency' => $workspace->currency,
            'is_active' => true,
        ]);

        return view('services.create', $this->formData($service, $current));
    }

    public function store(SaveServiceRequest $request, SaveService $save): RedirectResponse
    {
        Gate::authorize('create', Service::class);

        $this->save($request, new Service, $save);

        return to_route('services.index')->with('status', __('services.status.created'));
    }

    public function edit(Service $service, CurrentWorkspace $current): View
    {
        Gate::authorize('update', $service);

        return view('services.edit', $this->formData($service, $current));
    }

    public function update(SaveServiceRequest $request, Service $service, SaveService $save): RedirectResponse
    {
        Gate::authorize('update', $service);

        $this->save($request, $service, $save);

        return to_route('services.index')->with('status', __('services.status.updated'));
    }

    public function destroy(Service $service, DeleteService $delete): RedirectResponse
    {
        Gate::authorize('delete', $service);

        $delete->handle($service);

        return to_route('services.index')->with('status', __('services.status.deleted'));
    }

    private function save(SaveServiceRequest $request, Service $service, SaveService $save): void
    {
        $image = $request->file('image');

        try {
            $save->handle($service, $request->safe()->except(['image', 'remove_image']), $image instanceof UploadedFile ? $image : null, $request->boolean('remove_image'));
        } catch (StorageLimitReached) {
            throw ValidationException::withMessages(['image' => __('media.validation.storage_full')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Service $service, CurrentWorkspace $current): array
    {
        return [
            'service' => $service,
            'imageUrl' => $service->exists ? ($service->getFirstMediaUrl(Service::IMAGE, 'thumb') ?: null) : null,
            'locales' => Translations::startingWith($current->require()->defaultLocale),
            'priceTypes' => collect(PriceType::cases())->mapWithKeys(static fn (PriceType $type): array => [$type->value => $type->label()])->all(),
            'typesWithAmount' => array_values(array_map(static fn (PriceType $type): string => $type->value, array_filter(PriceType::cases(), static fn (PriceType $type): bool => $type->hasAmount()))),
            'currencies' => array_combine(Service::CURRENCIES, Service::CURRENCIES),
        ];
    }
}
