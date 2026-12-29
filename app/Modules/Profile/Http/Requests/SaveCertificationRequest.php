<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\Enums\ProfileCollection;
use App\Support\Localization\Translations;
use Illuminate\Validation\Validator;

/**
 * Add or edit a certificate. The name is required in the main language. Each date is a
 * month and a year, both or neither, and the expiry cannot come before the issue.
 */
class SaveCertificationRequest extends SaveProfileItemRequest
{
    protected function collection(): ProfileCollection
    {
        return ProfileCollection::Certifications;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('name', required: [$this->mainLanguage()], rules: ['string', 'max:160']),
            ...Translations::rules('issuer', required: [], rules: ['string', 'max:160']),
            'issued_month' => ['required_with:issued_year', ...$this->monthRules()],
            'issued_year' => ['required_with:issued_month', ...$this->yearRules()],
            'expiry_month' => ['required_with:expiry_year', ...$this->monthRules()],
            'expiry_year' => ['required_with:expiry_month', ...$this->yearRules()],
            'credential_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...Translations::attributes('name', __('profile.certifications.fields.name')),
            ...Translations::attributes('issuer', __('profile.certifications.fields.issuer')),
            'issued_month' => __('profile.certifications.fields.issued_month'),
            'issued_year' => __('profile.certifications.fields.issued_year'),
            'expiry_month' => __('profile.certifications.fields.expiry_month'),
            'expiry_year' => __('profile.certifications.fields.expiry_year'),
            'credential_url' => __('profile.certifications.fields.credential_url'),
        ];
    }

    protected function moreChecks(): array
    {
        return [
            function (Validator $validator): void {
                $issued = $this->monthIndex('issued_year', 'issued_month');
                $expiry = $this->monthIndex('expiry_year', 'expiry_month');

                if ($issued !== null && $expiry !== null && $expiry < $issued && ! $validator->errors()->hasAny(['expiry_year', 'expiry_month'])) {
                    $validator->errors()->add('expiry_year', __('profile.validation.expiry_before_issue'));
                }
            },
        ];
    }
}
