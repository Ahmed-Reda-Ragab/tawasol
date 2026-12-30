<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Sections\AppointmentSection;
use App\Modules\Sites\Sections\ReviewsSection;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new section from the editor's picker: a registered type, one of its variants,
 * and optionally the section of this website it goes after.
 */
class StoreSectionRequest extends FormRequest
{
    /**
     * Authorization is the policy check in WebsiteSectionController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $registry = app(SectionRegistry::class);

        return [
            'type' => ['required', 'string', Rule::in(array_keys(self::offeredTypes($registry, $this->website())))],
            'variant' => ['required', 'string', Rule::in($this->sectionType()?->variants() ?? [])],
            'after' => ['nullable', 'string', Rule::in($this->filled('after') ? $this->websiteSectionIds() : [])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('editor.fields.type'),
            'variant' => __('editor.fields.variant'),
            'after' => __('editor.fields.after'),
        ];
    }

    /**
     * The section types the website can add: every type, except Book Appointment while its
     * appointments are off (P3-16) and client reviews on the presets they are closed to.
     *
     * @return array<string, SectionType>
     */
    public static function offeredTypes(SectionRegistry $registry, Website $website): array
    {
        $appointments = AppointmentSettings::fromSettings($website->settings)->enabled;

        return array_filter($registry->all(), static fn (SectionType $type): bool => match ($type->key()) {
            AppointmentSection::KEY => $appointments,
            ReviewsSection::KEY => ReviewsSection::isOpenTo($website->preset_key),
            default => true,
        });
    }

    /**
     * The chosen type; only null before validation has passed.
     */
    public function sectionType(): ?SectionType
    {
        return app(SectionRegistry::class)->find($this->string('type')->toString());
    }

    /**
     * The section the new one goes after, or null for the end of the page.
     */
    public function afterSection(): ?PageSection
    {
        if (! $this->filled('after')) {
            return null;
        }

        return PageSection::query()
            ->where('website_id', $this->website()->id)
            ->find($this->string('after')->toString());
    }

    private function website(): Website
    {
        $website = $this->route('website');
        abort_unless($website instanceof Website, 404);

        return $website;
    }

    /**
     * @return list<string>
     */
    private function websiteSectionIds(): array
    {
        return array_values(PageSection::query()->where('website_id', $this->website()->id)->pluck('id')->all());
    }
}
