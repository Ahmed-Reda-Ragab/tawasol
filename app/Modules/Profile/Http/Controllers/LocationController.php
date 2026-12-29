<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Modules\Profile\Actions\DeleteProfileItem;
use App\Modules\Profile\Actions\SaveLocation;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Http\Requests\SaveLocationRequest;
use App\Modules\Profile\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The owner's locations and working hours (P3-15): list, add, edit and delete.
 */
class LocationController extends ProfileItemController
{
    public function index(): View
    {
        return $this->listPage(ProfileCollection::Locations);
    }

    public function create(): View
    {
        Gate::authorize('create', Location::class);

        return $this->formPage(ProfileCollection::Locations, new Location);
    }

    public function store(SaveLocationRequest $request, SaveLocation $save): RedirectResponse
    {
        Gate::authorize('create', Location::class);

        $save->handle(new Location, $request->validated(), $request->hasHours());

        return $this->backToList(ProfileCollection::Locations, 'created');
    }

    public function edit(Location $location): View
    {
        Gate::authorize('update', $location);

        return $this->formPage(ProfileCollection::Locations, $location);
    }

    public function update(SaveLocationRequest $request, Location $location, SaveLocation $save): RedirectResponse
    {
        Gate::authorize('update', $location);

        $save->handle($location, $request->validated(), $request->hasHours());

        return $this->backToList(ProfileCollection::Locations, 'updated');
    }

    public function destroy(Location $location, DeleteProfileItem $delete): RedirectResponse
    {
        Gate::authorize('delete', $location);

        $delete->handle($location);

        return $this->backToList(ProfileCollection::Locations, 'deleted');
    }
}
