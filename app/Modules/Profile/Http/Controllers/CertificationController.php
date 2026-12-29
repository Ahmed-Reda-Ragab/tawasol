<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Modules\Profile\Actions\DeleteProfileItem;
use App\Modules\Profile\Actions\SaveCertification;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Http\Requests\SaveCertificationRequest;
use App\Modules\Profile\Models\Certification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The owner's certifications: list, add, edit and delete.
 */
class CertificationController extends ProfileItemController
{
    public function index(): View
    {
        return $this->listPage(ProfileCollection::Certifications);
    }

    public function create(): View
    {
        Gate::authorize('create', Certification::class);

        return $this->formPage(ProfileCollection::Certifications, new Certification);
    }

    public function store(SaveCertificationRequest $request, SaveCertification $save): RedirectResponse
    {
        Gate::authorize('create', Certification::class);

        $save->handle(new Certification, $request->validated());

        return $this->backToList(ProfileCollection::Certifications, 'created');
    }

    public function edit(Certification $certification): View
    {
        Gate::authorize('update', $certification);

        return $this->formPage(ProfileCollection::Certifications, $certification);
    }

    public function update(SaveCertificationRequest $request, Certification $certification, SaveCertification $save): RedirectResponse
    {
        Gate::authorize('update', $certification);

        $save->handle($certification, $request->validated());

        return $this->backToList(ProfileCollection::Certifications, 'updated');
    }

    public function destroy(Certification $certification, DeleteProfileItem $delete): RedirectResponse
    {
        Gate::authorize('delete', $certification);

        $delete->handle($certification);

        return $this->backToList(ProfileCollection::Certifications, 'deleted');
    }
}
