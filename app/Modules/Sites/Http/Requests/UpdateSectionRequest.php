<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\Contracts\ChoosesItems;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\ItemChoice;
use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Sections\FormSectionType;
use App\Modules\Sites\Services\PaidQuestions;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changes to one section. Every part is optional, so a partial update (the list's
 * show/hide button, a later autosave of one field group) leaves the rest as it is.
 *
 * content is checked per website language with the type's own rules (SectionForm),
 * and every image must be in this website's library. settings.tone is one of
 * SectionTone; the settings that are not sent keep their stored values.
 *
 * binding is only for a type that shows items kept elsewhere (ChoosesItems): mode all
 * or chosen, the chosen ids (each one of the owner's items, at least one), and a limit.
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
            'settings.tone' => ['sometimes', 'string', Rule::enum(SectionTone::class)],
            'is_visible' => ['sometimes', 'boolean'],
            ...$this->bindingRules($type),
        ];

        if (! $this->has('content')) {
            return $rules;
        }

        if ($type === null) {
            return [...$rules, 'content' => ['prohibited']];
        }

        $website = $this->website();

        return [...$rules, ...app(SectionForm::class)->rules($type, $website->languages(), $website)];
    }

    /**
     * A new or changed question condition (S26) or file question (S27) needs a plan that
     * includes it.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $section = $this->route('section');

            if (! $this->sectionType() instanceof FormSectionType || ! $section instanceof PageSection) {
                return;
            }

            $language = $this->website()->languages()[0]->value;
            $key = SectionForm::PREFIX.".{$language}.".FormSectionType::QUESTIONS;

            foreach (app(PaidQuestions::class)->missing($this->input($key), $section->contentFor($language)[FormSectionType::QUESTIONS] ?? null) as $feature) {
                $validator->errors()->add($key, $feature === PaidQuestions::FILES ? __('editor.questions.files_locked') : __('editor.questions.conditions_locked'));
            }
        }];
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
            'settings.tone' => __('editor.fields.tone'),
            'is_visible' => __('editor.fields.is_visible'),
            'binding.mode' => __('editor.fields.binding_mode'),
            'binding.ids' => __('editor.fields.binding_ids'),
            'binding.ids.*' => __('editor.fields.binding_ids'),
            'binding.limit' => __('editor.fields.binding_limit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'binding.ids.required_if' => __('editor.binding.choose_one'),
        ];
    }

    /**
     * The validated changes, only for the parts that were sent.
     *
     * @return array{content?: array<string, mixed>, variant?: string, in_menu?: bool, tone?: SectionTone, is_visible?: bool, binding?: array<string, mixed>}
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

        if ($this->has('settings.tone')) {
            $changes['tone'] = $this->enum('settings.tone', SectionTone::class) ?? SectionTone::Default;
        }

        if ($this->has('is_visible')) {
            $changes['is_visible'] = $this->boolean('is_visible');
        }

        $type = $this->sectionType();

        if ($type instanceof ChoosesItems && isset($validated['binding']) && is_array($validated['binding'])) {
            $changes['binding'] = $this->binding($type, $validated['binding']);
        }

        return $changes;
    }

    /**
     * Rules for the items a ChoosesItems section shows, when they are sent; any other type takes no binding.
     *
     * @return array<string, list<mixed>>
     */
    private function bindingRules(?SectionType $type): array
    {
        if (! $this->has('binding')) {
            return [];
        }

        if (! $type instanceof ChoosesItems) {
            return ['binding' => ['prohibited']];
        }

        $offered = array_map(
            static fn (ItemChoice $choice): string => $choice->id,
            $type->itemChoices($this->website()->default_locale),
        );

        return [
            'binding' => ['array'],
            'binding.mode' => ['required', 'string', Rule::in([ChoosesItems::ALL, ChoosesItems::CHOSEN])],
            'binding.ids' => ['nullable', 'array', 'required_if:binding.mode,'.ChoosesItems::CHOSEN],
            'binding.ids.*' => ['string', 'distinct', Rule::in($offered)],
            'binding.limit' => ['required', 'integer', 'min:1', 'max:'.$type->maxLimit()],
        ];
    }

    /**
     * The binding to store: the type's source, the chosen ids (null for every item) and the limit.
     *
     * @param  array<string, mixed>  $input  validated binding
     * @return array<string, mixed>
     */
    private function binding(ChoosesItems $type, array $input): array
    {
        $ids = ($input['mode'] ?? null) === ChoosesItems::CHOSEN && is_array($input['ids'] ?? null)
            ? array_values(array_map(strval(...), $input['ids']))
            : null;

        return [...($type->defaultBinding() ?? []), 'ids' => $ids, 'limit' => (int) ($input['limit'] ?? $type->limit(null))];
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
