<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * The profile form. The name is required in the workspace's default language;
 * everything else, and every other language, is optional.
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * Authorization is the policy check in ProfileController.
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
        $mainLanguage = app(CurrentWorkspace::class)->require()->defaultLocale;

        return [
            ...Translations::rules('name', required: [$mainLanguage], rules: ['string', 'max:120']),
            ...Translations::rules('headline', required: [], rules: ['string', 'max:160']),
            ...Translations::rules('location', required: [], rules: ['string', 'max:120']),
            ...Translations::rules('bio', required: [], rules: ['string', 'max:2000']),
            'public_email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'public_phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9][0-9\s\-()]{5,30}$/'],
            'photo' => [
                'nullable',
                File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(5 * 1024)
                    ->dimensions(Rule::dimensions()->minWidth(200)->minHeight(200)->maxWidth(6000)->maxHeight(6000)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...Translations::attributes('name', __('profile.fields.name')),
            ...Translations::attributes('headline', __('profile.fields.headline')),
            ...Translations::attributes('location', __('profile.fields.location')),
            ...Translations::attributes('bio', __('profile.fields.bio')),
            'public_email' => __('profile.fields.public_email'),
            'public_phone' => __('profile.fields.public_phone'),
            'photo' => __('profile.fields.photo'),
        ];
    }
}
