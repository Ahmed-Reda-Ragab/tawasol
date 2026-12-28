<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changes to one section. Every part is optional, so a partial update (the list's
 * show/hide button, a later autosave of one field group) leaves the rest as it is.
 *
 * content is checked per website language with the type's own rules (SectionForm).
 */
class UpdateSectionRequest extends FormRequest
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
        $type = $this->sectionType();

        $rules = [
            'variant' => ['sometimes', 'required', 'string', Rule::in($type?->variants() ?? [])],
            'settings' => ['sometimes', 'array'],
            'settings.in_menu' => ['sometimes', 'boolean'],
            'is_visible' => ['sometimes', 'boolean'],
        ];

        if (! $this->has('content')) {
            return $rules;
        }

        if ($type === null) {
            return [...$rules, 'content' => ['prohibited']];
        }

        return [...$rules, ...app(SectionForm::class)->rules($type, $this->website()->languages())];
    }

    /**
     * Fields are named by label and language: "title (English)".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $type = $this->sectionType();
        $fields = $type === null ? [] : app(SectionForm::class)->attributes($type, $this->website()->languages());

        return [
            ...$fields,
            'variant' => __('editor.fields.variant'),
            'settings.in_menu' => __('editor.fields.in_menu'),
            'is_visible' => __('editor.fields.is_visible'),
        ];
    }

    /**
     * The validated changes, only for the parts that were sent.
     *
     * @return array{content?: array<string, mixed>, variant?: string, in_menu?: bool, is_visible?: bool}
     */
    public function changes(): array
    {
        $validated = $this->validated();
        $changes = [];

        if (isset($validated['content']) && is_array($validated['content'])) {
            $changes['content'] = $validated['content'];
        }

        if (isset($validated['variant'])) {
            $changes['variant'] = (string) $validated['variant'];
        }

        if ($this->has('settings.in_menu')) {
            $changes['in_menu'] = $this->boolean('settings.in_menu');
        }

        if ($this->has('is_visible')) {
            $changes['is_visible'] = $this->boolean('is_visible');
        }

        return $changes;
    }

    private function sectionType(): ?SectionType
    {
        $section = $this->route('section');

        return $section instanceof PageSection ? app(SectionRegistry::class)->find($section->type) : null;
    }

    private function website(): Website
    {
        $website = $this->route('website');
        abort_unless($website instanceof Website, 404);

        return $website;
    }
}
