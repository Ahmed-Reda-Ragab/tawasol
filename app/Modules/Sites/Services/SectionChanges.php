<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;

/**
 * Applies an editor's validated changes to a section model without saving it. UpdateSection
 * saves the result; the live preview (SectionPreview) draws it and throws it away, so the
 * preview shows exactly what a save would store.
 */
final class SectionChanges
{
    public function __construct(
        private readonly SectionRegistry $sections,
        private readonly SectionForm $form,
    ) {}

    /**
     * Content is cleaned per website language and takes the type's current schema version.
     * The stored content of a language the website no longer uses is kept (P2-09), upgraded to
     * the same schema version, so switching that language on again brings it back.
     * The menu choice and the tone are merged into the stored settings, so other settings stay.
     * A binding (the items a ChoosesItems section shows) replaces the stored one.
     *
     * @param  array{content?: array<string, mixed>, variant?: string, in_menu?: bool, tone?: SectionTone, is_visible?: bool, binding?: array<string, mixed>}  $changes  validated input
     */
    public function apply(Website $website, PageSection $section, array $changes): void
    {
        $type = $this->sections->find($section->type);

        if ($type !== null && array_key_exists('content', $changes)) {
            $clean = $this->form->sanitize($type, $changes['content'], $website->languages());
            $dormant = array_diff_key($section->content, $clean);

            if ($section->schema_version < $type->schemaVersion()) {
                $dormant = array_map(fn (array $values): array => $type->upgrade($values, $section->schema_version), $dormant);
            }

            $section->content = [...$dormant, ...$clean];
            $section->schema_version = $type->schemaVersion();
        }

        if (array_key_exists('variant', $changes)) {
            $section->variant = $changes['variant'];
        }

        if (array_key_exists('in_menu', $changes)) {
            $section->settings = [...($section->settings ?? []), 'in_menu' => $changes['in_menu']];
        }

        if (array_key_exists('tone', $changes)) {
            $section->settings = [...($section->settings ?? []), 'tone' => $changes['tone']->value];
        }

        if (array_key_exists('is_visible', $changes)) {
            $section->is_visible = $changes['is_visible'];
        }

        if (array_key_exists('binding', $changes)) {
            $section->binding = $changes['binding'];
        }
    }
}
