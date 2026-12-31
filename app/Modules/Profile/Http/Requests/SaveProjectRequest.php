<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Models\Project;
use App\Support\Localization\Translations;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Add or edit a project. The title is required in the main language. The cover and the
 * other images are JPEG, PNG or WebP within the media size limit, and at most six other
 * images remain once the removed ones are gone and the new ones are added.
 */
class SaveProjectRequest extends SaveProfileItemRequest
{
    /** The longest side in pixels, as in a website's library. */
    public const int MAX_SIDE = 6000;

    protected function collection(): ProfileCollection
    {
        return ProfileCollection::Projects;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('title', required: [$this->mainLanguage()], rules: ['string', 'max:120']),
            ...Translations::rules('summary', required: [], rules: ['string', 'max:500']),
            ...Translations::rules('role', required: [], rules: ['string', 'max:120']),
            ...Translations::rules('category', required: [], rules: ['string', 'max:40']),
            ...Translations::rules('client_industry', required: [], rules: ['string', 'max:80']),
            ...Translations::rules('problem', required: [], rules: ['string', 'max:1000']),
            ...Translations::rules('solution', required: [], rules: ['string', 'max:1000']),
            ...Translations::rules('tools', required: [], rules: ['string', 'max:200']),
            ...Translations::rules('result', required: [], rules: ['string', 'max:1000']),
            'is_featured' => ['boolean'],
            'link' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'year' => $this->yearRules(),
            'cover' => ['nullable', $this->imageRule()],
            'remove_cover' => ['boolean'],
            'images' => ['nullable', 'array', 'max:'.Project::MAX_IMAGES],
            'images.*' => [$this->imageRule()],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string', Rule::in($this->storedImageUuids())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...Translations::attributes('title', __('profile.projects.fields.title')),
            ...Translations::attributes('summary', __('profile.projects.fields.summary')),
            ...Translations::attributes('role', __('profile.projects.fields.role')),
            ...Translations::attributes('category', __('profile.projects.fields.category')),
            ...Translations::attributes('client_industry', __('profile.projects.fields.client_industry')),
            ...Translations::attributes('problem', __('profile.projects.fields.problem')),
            ...Translations::attributes('solution', __('profile.projects.fields.solution')),
            ...Translations::attributes('tools', __('profile.projects.fields.tools')),
            ...Translations::attributes('result', __('profile.projects.fields.result')),
            'is_featured' => __('profile.projects.fields.is_featured'),
            'link' => __('profile.projects.fields.link'),
            'year' => __('profile.projects.fields.year'),
            'cover' => __('profile.projects.fields.cover'),
            'images' => __('profile.projects.fields.images'),
            'images.*' => __('profile.projects.fields.image'),
            'remove_images.*' => __('profile.projects.fields.image'),
        ];
    }

    /**
     * The new images, in the order they were chosen.
     *
     * @return list<UploadedFile>
     */
    public function newImages(): array
    {
        $files = $this->file('images');

        return match (true) {
            is_array($files) => array_values($files),
            $files instanceof UploadedFile => [$files],
            default => [],
        };
    }

    /**
     * The uuids of the edited project's images chosen for removal; anything else is ignored.
     *
     * @return list<string>
     */
    public function removedImages(): array
    {
        $chosen = $this->input('remove_images', []);

        return array_values(array_intersect($this->storedImageUuids(), is_array($chosen) ? array_filter($chosen, is_string(...)) : []));
    }

    protected function moreChecks(): array
    {
        return [
            function (Validator $validator): void {
                $remaining = count(array_diff($this->storedImageUuids(), $this->removedImages())) + count($this->newImages());

                if ($remaining > Project::MAX_IMAGES && ! $validator->errors()->has('images')) {
                    $validator->errors()->add('images', __('profile.validation.too_many_images', ['max' => Project::MAX_IMAGES]));
                }
            },
        ];
    }

    private function imageRule(): File
    {
        return File::image()
            ->types(['jpg', 'jpeg', 'png', 'webp'])
            ->max(intdiv((int) config('media-library.max_file_size'), 1024))
            ->dimensions(Rule::dimensions()->maxWidth(self::MAX_SIDE)->maxHeight(self::MAX_SIDE));
    }

    /**
     * The uuids of the edited project's images; none for a new project.
     *
     * @return list<string>
     */
    private function storedImageUuids(): array
    {
        $project = $this->route('project');

        if (! $project instanceof Project) {
            return [];
        }

        return $project->getMedia(Project::IMAGES)->map(static fn (Media $media): string => (string) $media->uuid)->values()->all();
    }
}
