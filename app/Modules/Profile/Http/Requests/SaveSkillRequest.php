<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Models\Skill;
use App\Support\Localization\Translations;

/**
 * Add or edit a skill. The name is required in the main language; the level (1 to 5)
 * and the group are optional.
 */
class SaveSkillRequest extends SaveProfileItemRequest
{
    protected function collection(): ProfileCollection
    {
        return ProfileCollection::Skills;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('name', required: [$this->mainLanguage()], rules: ['string', 'max:60']),
            ...Translations::rules('group', required: [], rules: ['string', 'max:60']),
            'level' => ['nullable', 'integer', 'between:1,'.Skill::MAX_LEVEL],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...Translations::attributes('name', __('profile.skills.fields.name')),
            ...Translations::attributes('group', __('profile.skills.fields.group')),
            'level' => __('profile.skills.fields.level'),
        ];
    }
}
