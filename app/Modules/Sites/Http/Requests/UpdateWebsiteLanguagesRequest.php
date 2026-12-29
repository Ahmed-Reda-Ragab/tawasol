<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Enums\Locale;
use App\Modules\Sites\Enums\SiteLanguages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The website's languages (P2-09): languages, one of SiteLanguages (ar, en, ar_en, en_ar),
 * which also names the default language, the first one.
 */
class UpdateWebsiteLanguagesRequest extends FormRequest
{
    /**
     * Authorization is the policy check in WebsiteLanguageController.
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
        return [
            'languages' => ['required', 'string', Rule::enum(SiteLanguages::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'languages' => __('websites.fields.languages'),
        ];
    }

    /**
     * The chosen languages, the default first.
     *
     * @return list<Locale>
     */
    public function locales(): array
    {
        return SiteLanguages::from($this->string('languages')->toString())->locales();
    }
}
