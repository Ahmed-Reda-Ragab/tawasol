<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\Enums\ProfileCollection;
use App\Support\Localization\Translations;
use Illuminate\Validation\Validator;

/**
 * Add or edit a degree or course. The degree is required in the main language; both
 * years are optional, and the end cannot come before the start.
 */
class SaveEducationRequest extends SaveProfileItemRequest
{
    protected function collection(): ProfileCollection
    {
        return ProfileCollection::Education;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('degree', required: [$this->mainLanguage()], rules: ['string', 'max:120']),
            ...Translations::rules('institution', required: [], rules: ['string', 'max:160']),
            ...Translations::rules('field', required: [], rules: ['string', 'max:120']),
            ...Translations::rules('description', required: [], rules: ['string', 'max:1000']),
            'start_year' => $this->yearRules(),
            'end_year' => $this->yearRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...Translations::attributes('degree', __('profile.education.fields.degree')),
            ...Translations::attributes('institution', __('profile.education.fields.institution')),
            ...Translations::attributes('field', __('profile.education.fields.field')),
            ...Translations::attributes('description', __('profile.education.fields.description')),
            'start_year' => __('profile.education.fields.start_year'),
            'end_year' => __('profile.education.fields.end_year'),
        ];
    }

    protected function moreChecks(): array
    {
        return [
            function (Validator $validator): void {
                $start = $this->input('start_year');
                $end = $this->input('end_year');

                if (is_numeric($start) && is_numeric($end) && (int) $end < (int) $start && ! $validator->errors()->has('end_year')) {
                    $validator->errors()->add('end_year', __('profile.validation.end_before_start'));
                }
            },
        ];
    }
}
