<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Enums\Locale;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\AutoReplySettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A website's auto-reply (P3-09): enabled, and text.{code} for each of the website's
 * languages, plain text up to AutoReplySettings::TEXT_MAX_LENGTH characters (empty
 * means the default text).
 */
class UpdateAutoReplyRequest extends FormRequest
{
    /**
     * Authorization is the policy check in WebsiteAutoReplyController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'enabled' => ['boolean'],
            'text' => ['nullable', 'array'],
        ];

        foreach ($this->languages() as $locale) {
            $rules["text.{$locale->value}"] = ['nullable', 'string', 'max:'.AutoReplySettings::TEXT_MAX_LENGTH];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->languages() as $locale) {
            $attributes["text.{$locale->value}"] = __('websites.auto_reply.text_in', ['language' => $locale->nativeName()]);
        }

        return $attributes;
    }

    /**
     * The texts sent for the website's languages, trimmed, with Windows line breaks made plain.
     *
     * @return array<string, string>
     */
    public function texts(): array
    {
        $texts = [];

        foreach ($this->languages() as $locale) {
            $text = $this->input("text.{$locale->value}");
            $texts[$locale->value] = is_string($text) ? trim(str_replace("\r\n", "\n", $text)) : '';
        }

        return $texts;
    }

    /**
     * @return list<Locale>
     */
    private function languages(): array
    {
        $website = $this->route('website');

        return $website instanceof Website ? $website->languages() : [];
    }
}
