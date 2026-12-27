<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\SiteContext;

/**
 * Derives rules and sanitizing from fields(), so a section type only declares
 * its key, category, fields, variants and defaults.
 */
abstract class AbstractSectionType implements SectionType
{
    public function schemaVersion(): int
    {
        return 1;
    }

    public function rules(): array
    {
        $rules = [];

        foreach ($this->fields() as $field) {
            $rules = [...$rules, ...$field->rules()];
        }

        return $rules;
    }

    public function defaultBinding(): ?array
    {
        return null;
    }

    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return [];
    }

    public function sanitize(array $content): array
    {
        $clean = [];

        foreach ($this->fields() as $field) {
            if (array_key_exists($field->key, $content)) {
                $clean[$field->key] = $field->sanitize($content[$field->key]);
            }
        }

        return $clean;
    }

    public function upgrade(array $content, int $fromVersion): array
    {
        return $content;
    }
}
