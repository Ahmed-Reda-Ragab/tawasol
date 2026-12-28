<?php

declare(strict_types=1);

namespace App\Modules\Sites\Rules;

use App\Modules\Sites\Models\Website;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * An image field's value must be the uuid of an image in this website's library
 * (P1-26), never one from another website, even of the same workspace.
 *
 * Each uuid is looked up once per rule instance, so one instance can check every
 * image of a form.
 */
final class ImageInWebsiteLibrary implements ValidationRule
{
    /** @var array<string, bool> */
    private array $checked = [];

    public function __construct(private readonly Website $website) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Str::isUuid($value) || ! $this->inLibrary($value)) {
            $fail('media.validation.not_in_library')->translate();
        }
    }

    private function inLibrary(string $uuid): bool
    {
        return $this->checked[$uuid] ??= $this->website->libraryImages()->where('uuid', $uuid)->exists();
    }
}
