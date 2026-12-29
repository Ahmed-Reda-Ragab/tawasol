<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Support\Facades\DB;

/**
 * Saves the changes the owner made to one section. Only the given parts change,
 * so the list can hide a section without sending its content.
 */
final class UpdateSection
{
    public function __construct(
        private readonly SectionRegistry $sections,
        private readonly SectionForm $form,
    ) {}

    /**
     * Content is cleaned per website language and stored with the type's current schema version.
     * The menu choice and the tone are merged into the stored settings, so other settings stay.
     * A binding (the items a ChoosesItems section shows) replaces the stored one.
     *
     * @param  array{content?: array<string, mixed>, variant?: string, in_menu?: bool, tone?: SectionTone, is_visible?: bool, binding?: array<string, mixed>}  $changes  validated input
     */
    public function handle(Website $website, PageSection $section, array $changes): PageSection
    {
        return DB::transaction(function () use ($website, $section, $changes): PageSection {
            $type = $this->sections->find($section->type);

            if ($type !== null && array_key_exists('content', $changes)) {
                $section->content = $this->form->sanitize($type, $changes['content'], $website->languages());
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

            $section->save();

            return $section;
        });
    }
}
