<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Modules\Profile\Actions\DeleteProfileItem;
use App\Modules\Profile\Actions\SaveProject;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Exceptions\StorageLimitReached;
use App\Modules\Profile\Http\Requests\SaveProjectRequest;
use App\Modules\Profile\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The owner's projects with their images: list, add, edit and delete.
 */
class ProjectController extends ProfileItemController
{
    public function index(): View
    {
        return $this->listPage(ProfileCollection::Projects);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return $this->formPage(ProfileCollection::Projects, new Project, $this->imageData(new Project));
    }

    public function store(SaveProjectRequest $request, SaveProject $save): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $this->save($request, new Project, $save);

        return $this->backToList(ProfileCollection::Projects, 'created');
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        return $this->formPage(ProfileCollection::Projects, $project, $this->imageData($project));
    }

    public function update(SaveProjectRequest $request, Project $project, SaveProject $save): RedirectResponse
    {
        Gate::authorize('update', $project);

        $this->save($request, $project, $save);

        return $this->backToList(ProfileCollection::Projects, 'updated');
    }

    public function destroy(Project $project, DeleteProfileItem $delete): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $delete->handle($project);

        return $this->backToList(ProfileCollection::Projects, 'deleted');
    }

    private function save(SaveProjectRequest $request, Project $project, SaveProject $save): void
    {
        $cover = $request->file('cover');

        try {
            $save->handle(
                $project,
                $request->safe()->except(['cover', 'images', 'remove_cover', 'remove_images']),
                $cover instanceof UploadedFile ? $cover : null,
                $request->newImages(),
                $request->boolean('remove_cover'),
                $request->removedImages(),
            );
        } catch (StorageLimitReached) {
            throw ValidationException::withMessages(['images' => __('media.validation.storage_full')]);
        }
    }

    /**
     * The stored cover and images as thumbnails for the form.
     *
     * @return array{cover: array{uuid: string, url: string}|null, images: list<array{uuid: string, url: string}>}
     */
    private function imageData(Project $project): array
    {
        $thumbnail = static fn (Media $media): array => ['uuid' => (string) $media->uuid, 'url' => $media->getUrl('thumb')];
        $cover = $project->exists ? $project->getFirstMedia(Project::COVER) : null;

        return [
            'cover' => $cover === null ? null : $thumbnail($cover),
            'images' => $project->exists ? $project->getMedia(Project::IMAGES)->map($thumbnail)->values()->all() : [],
        ];
    }
}
