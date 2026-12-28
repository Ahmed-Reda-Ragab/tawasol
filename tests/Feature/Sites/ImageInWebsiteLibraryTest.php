<?php

declare(strict_types=1);

use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Rules\ImageInWebsiteLibrary;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = enterWorkspace();
    $this->website = Website::factory()->create();
});

/**
 * The uuid of a new image in the website's library.
 */
function libraryRuleImage(Website $website): string
{
    return (string) app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('photo.jpg', 40, 30))->uuid;
}

/**
 * @return array<string, list<string>>
 */
function libraryRuleErrors(Website $website, mixed $value): array
{
    return Validator::make(['image' => $value], ['image' => [new ImageInWebsiteLibrary($website)]])->errors()->toArray();
}

it('accepts an image from this website\'s library', function (): void {
    expect(libraryRuleErrors($this->website, libraryRuleImage($this->website)))->toBe([]);
});

it('refuses another website\'s image of the same workspace', function (): void {
    $uuid = libraryRuleImage(Website::factory()->create());

    expect(libraryRuleErrors($this->website, $uuid))->toBe(['image' => [__('media.validation.not_in_library')]]);
});

it('refuses an image of another workspace', function (): void {
    $uuid = app(CurrentWorkspace::class)->runAs(
        Workspace::factory()->create()->toContext(),
        fn (): string => libraryRuleImage(Website::factory()->create()),
    );

    expect(libraryRuleErrors($this->website, $uuid))->toBe(['image' => [__('media.validation.not_in_library')]]);
});

it('refuses values that are not an image uuid of the library', function (mixed $value): void {
    libraryRuleImage($this->website);

    expect(libraryRuleErrors($this->website, $value))->toBe(['image' => [__('media.validation.not_in_library')]]);
})->with([
    'a random uuid' => ['0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90'],
    'not a uuid' => ['photo.jpg'],
    'a number' => [42],
    'an array' => [['0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90']],
    'a quote' => ["' OR 1=1 --"],
]);
