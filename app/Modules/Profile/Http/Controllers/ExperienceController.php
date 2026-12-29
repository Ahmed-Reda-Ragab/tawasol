<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Modules\Profile\Actions\DeleteProfileItem;
use App\Modules\Profile\Actions\SaveExperience;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Http\Requests\SaveExperienceRequest;
use App\Modules\Profile\Models\Experience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The owner's work experience: list, add, edit and delete.
 */
class ExperienceController extends ProfileItemController
{
    public function index(): View
    {
        return $this->listPage(ProfileCollection::Experience);
    }

    public function create(): View
    {
        Gate::authorize('create', Experience::class);

        return $this->formPage(ProfileCollection::Experience, new Experience(['is_current' => true]));
    }

    public function store(SaveExperienceRequest $request, SaveExperience $save): RedirectResponse
    {
        Gate::authorize('create', Experience::class);

        $save->handle(new Experience, $request->validated());

        return $this->backToList(ProfileCollection::Experience, 'created');
    }

    public function edit(Experience $experience): View
    {
        Gate::authorize('update', $experience);

        return $this->formPage(ProfileCollection::Experience, $experience);
    }

    public function update(SaveExperienceRequest $request, Experience $experience, SaveExperience $save): RedirectResponse
    {
        Gate::authorize('update', $experience);

        $save->handle($experience, $request->validated());

        return $this->backToList(ProfileCollection::Experience, 'updated');
    }

    public function destroy(Experience $experience, DeleteProfileItem $delete): RedirectResponse
    {
        Gate::authorize('delete', $experience);

        $delete->handle($experience);

        return $this->backToList(ProfileCollection::Experience, 'deleted');
    }
}
