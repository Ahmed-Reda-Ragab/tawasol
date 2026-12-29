<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Models\PageSection;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * The editor's words for section types, categories, variants and sections, in the
 * dashboard language. A type or variant without a translation yet gets a readable
 * name from its key instead of a raw translation key.
 */
final class SectionLabels
{
    public function typeName(string $type): string
    {
        return $this->translated("sections.types.{$type}") ?? Str::headline($type);
    }

    public function typeDescription(string $type): ?string
    {
        return $this->translated("editor.types.{$type}");
    }

    public function categoryName(SectionCategory $category): string
    {
        return $this->translated("editor.categories.{$category->value}") ?? Str::headline($category->value);
    }

    /**
     * The layout's name; a type may name one of its layouts its own way
     * (editor.type_variants.{type}.{variant}: the contact form's "split" is "Form beside your details").
     */
    public function variantName(string $variant, ?string $type = null): string
    {
        $own = $type !== null ? $this->translated("editor.type_variants.{$type}.{$variant}") : null;

        return $own ?? $this->translated("editor.variants.{$variant}") ?? Str::headline($variant);
    }

    /**
     * The section's own title in the given content language, as plain text, or null when it has none.
     */
    public function title(PageSection $section, Locale $contentLocale): ?string
    {
        $title = $section->contentFor($contentLocale->value)['title'] ?? null;

        if (! is_string($title)) {
            return null;
        }

        $title = trim(strip_tags($title));

        return $title === '' ? null : Str::limit($title, 40);
    }

    /**
     * Names a section in the list, in button labels and in announcements: "Services" or "Services: My services".
     */
    public function sectionName(PageSection $section, Locale $contentLocale): string
    {
        $type = $this->typeName($section->type);
        $title = $this->title($section, $contentLocale);

        return $title === null ? $type : __('editor.section_name', ['type' => $type, 'title' => $title]);
    }

    private function translated(string $key): ?string
    {
        if (! Lang::has($key)) {
            return null;
        }

        $line = __($key);

        return is_string($line) && $line !== '' ? $line : null;
    }
}
