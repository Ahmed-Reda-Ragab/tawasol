<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Exceptions\StorageLimitReached;
use App\Modules\Profile\Models\Project;
use App\Support\Localization\Translations;
use App\Support\Media\ImageSize;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;

/**
 * Creates a project at the end of the list, or updates one, with its images: a new
 * cover replaces the old one, chosen images are removed, and new ones are added after
 * the rest. SaveProjectRequest checked the files and that at most six images remain;
 * the plan's storage is checked here, so no route can skip it.
 *
 * Each stored name comes from the sniffed type, so a client name such as
 * "shell.php.jpg" never reaches the disk.
 */
final class SaveProject
{
    private const int BYTES_PER_MB = 1024 * 1024;

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
        private readonly ImageSize $sizes,
    ) {}

    /**
     * @param  array<string, mixed>  $input  validated SaveProjectRequest data
     * @param  list<UploadedFile>  $newImages
     * @param  list<string>  $removedImages  media uuids of this project's images
     *
     * @throws StorageLimitReached
     */
    public function handle(Project $project, array $input, ?UploadedFile $cover = null, array $newImages = [], bool $removeCover = false, array $removedImages = []): Project
    {
        $this->ensureRoomFor(array_values(array_filter([$cover, ...$newImages])));

        foreach ($project->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $project->replaceTranslations($field, Translations::filled($values));
        }

        $project->fill([
            'link' => filled($input['link'] ?? null) ? (string) $input['link'] : null,
            'year' => is_numeric($input['year'] ?? null) ? (int) $input['year'] : null,
            'is_featured' => (bool) ($input['is_featured'] ?? false),
        ]);

        if (! $project->exists) {
            $project->sort_order = Project::nextSortOrder();
        }

        $project->save();

        if ($removeCover && $cover === null) {
            $project->clearMediaCollection(Project::COVER);
        }

        foreach ($project->getMedia(Project::IMAGES) as $media) {
            if (in_array((string) $media->uuid, $removedImages, true)) {
                $media->delete();
            }
        }

        if ($cover !== null) {
            $this->attach($project, $cover, Project::COVER);
        }

        foreach ($newImages as $image) {
            $this->attach($project, $image, Project::IMAGES);
        }

        ProfileUpdated::dispatch($project->workspace_id);

        return $project;
    }

    private function attach(Project $project, UploadedFile $file, string $collection): void
    {
        $project->addMedia($file)
            ->usingName('image')
            ->usingFileName('file.'.($file->guessExtension() ?? 'img'))
            ->withCustomProperties($this->sizes->upright($file))
            ->toMediaCollection($collection);
    }

    /**
     * @param  list<UploadedFile>  $files
     *
     * @throws StorageLimitReached
     */
    private function ensureRoomFor(array $files): void
    {
        if ($files === []) {
            return;
        }

        $remaining = $this->entitlements->for($this->current->require())->remaining('storage.mb');
        $bytes = array_sum(array_map(static fn (UploadedFile $file): int => (int) $file->getSize(), $files));

        if ($remaining !== null && $bytes > $remaining * self::BYTES_PER_MB) {
            throw StorageLimitReached::create();
        }
    }
}
