<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Modules\Profile\Actions\DeleteProfileItem;
use App\Modules\Profile\Actions\SaveEducation;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Http\Requests\SaveEducationRequest;
use App\Modules\Profile\Models\Education;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The owner's education: list, add, edit and delete.
 */
class EducationController extends ProfileItemController
{
    public function index(): View
    {
        return $this->listPage(ProfileCollection::Education);
    }

    public function create(): View
    {
        Gate::authorize('create', Education::class);

        return $this->formPage(ProfileCollection::Education, new Education);
    }

    public function store(SaveEducationRequest $request, SaveEducation $save): RedirectResponse
    {
        Gate::authorize('create', Education::class);

        $save->handle(new Education, $request->validated());

        return $this->backToList(ProfileCollection::Education, 'created');
    }

    public function edit(Education $education): View
    {
        Gate::authorize('update', $education);

        return $this->formPage(ProfileCollection::Education, $education);
    }

    public function update(SaveEducationRequest $request, Education $education, SaveEducation $save): RedirectResponse
    {
        Gate::authorize('update', $education);

        $save->handle($education, $request->validated());

        return $this->backToList(ProfileCollection::Education, 'updated');
    }

    public function destroy(Education $education, DeleteProfileItem $delete): RedirectResponse
    {
        Gate::authorize('delete', $education);

        $delete->handle($education);

        return $this->backToList(ProfileCollection::Education, 'deleted');
    }
}
