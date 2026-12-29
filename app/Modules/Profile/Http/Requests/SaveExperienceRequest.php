<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\Enums\ProfileCollection;
use App\Support\Localization\Translations;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Add or edit a role. The role is required in the main language; the start month is
 * required, and the end month too unless the role is current. The end cannot come
 * before the start.
 */
class SaveExperienceRequest extends SaveProfileItemRequest
{
    protected function collection(): ProfileCollection
    {
        return ProfileCollection::Experience;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isCurrent = $this->boolean('is_current');

        return [
            ...Translations::rules('role', required: [$this->mainLanguage()], rules: ['string', 'max:120']),
            ...Translations::rules('organization', required: [], rules: ['string', 'max:120']),
            ...Translations::rules('location', required: [], rules: ['string', 'max:120']),
            ...Translations::rules('description', required: [], rules: ['string', 'max:2000']),
            'start_month' => $this->monthRules(required: true),
            'start_year' => $this->yearRules(required: true),
            'is_current' => ['boolean'],
            'end_month' => [Rule::excludeIf($isCurrent), ...$this->monthRules(required: true)],
            'end_year' => [Rule::excludeIf($isCurrent), ...$this->yearRules(required: true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...Translations::attributes('role', __('profile.experience.fields.role')),
            ...Translations::attributes('organization', __('profile.experience.fields.organization')),
            ...Translations::attributes('location', __('profile.experience.fields.location')),
            ...Translations::attributes('description', __('profile.experience.fields.description')),
            'start_month' => __('profile.experience.fields.start_month'),
            'start_year' => __('profile.experience.fields.start_year'),
            'is_current' => __('profile.experience.fields.is_current'),
            'end_month' => __('profile.experience.fields.end_month'),
            'end_year' => __('profile.experience.fields.end_year'),
        ];
    }

    protected function moreChecks(): array
    {
        return [
            function (Validator $validator): void {
                $start = $this->monthIndex('start_year', 'start_month');
                $end = $this->monthIndex('end_year', 'end_month');

                if (! $this->boolean('is_current') && $start !== null && $end !== null && $end < $start && ! $validator->errors()->hasAny(['end_year', 'end_month'])) {
                    $validator->errors()->add('end_year', __('profile.validation.end_before_start'));
                }
            },
        ];
    }
}
