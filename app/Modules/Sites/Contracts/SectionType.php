<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\Field;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * A kind of website section: its fields drive the editor form, validation,
 * defaults and rendering (plan §5.7). Registered in SectionRegistry.
 *
 * Content is stored per locale; everything here describes one locale's values.
 */
interface SectionType
{
    /**
     * Stable identifier stored in page_sections.type, e.g. "services".
     */
    public function key(): string;

    public function category(): SectionCategory;

    /**
     * Bumped on a breaking change to the fields; upgrade() converts older content.
     */
    public function schemaVersion(): int;

    /**
     * @return list<Field>
     */
    public function fields(): array;

    /**
     * Validation rules for one locale's content, keyed relative to it ("title", "items.*.name").
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array;

    /**
     * Layout variants, the default first, e.g. ['cards', 'list'].
     *
     * @return list<string>
     */
    public function variants(): array;

    /**
     * Starting content for a new section in this language and preset.
     *
     * @return array<string, mixed>
     */
    public function defaults(Locale $locale, string $presetKey): array;

    /**
     * Where a new section of this type reads live data from, or null for none.
     *
     * @return array<string, mixed>|null
     */
    public function defaultBinding(): ?array;

    /**
     * Live data the section's view needs besides its content, such as the services it lists.
     *
     * @param  array<string, mixed>  $content  one locale's content
     * @param  array<string, mixed>|null  $binding
     * @return array<string, mixed>
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array;

    /**
     * Cleans validated content before it is stored (rich text is purified).
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function sanitize(array $content): array;

    /**
     * Converts content saved with an older schema version to the current one.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function upgrade(array $content, int $fromVersion): array;
}
