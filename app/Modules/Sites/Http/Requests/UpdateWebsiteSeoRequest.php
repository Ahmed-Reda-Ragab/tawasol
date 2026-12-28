<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Enums\Locale;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Rules\ImageInWebsiteLibrary;
use App\Modules\Sites\Services\SeoDefaults;
use Illuminate\Foundation\Http\FormRequest;

/**
 * SEO settings (P1-24), per website language: title[ar] (at most 60 characters),
 * description[ar] (at most 160) and image[ar] (a uuid from this website's library, or
 * empty for the profile photo); plus index (search engines may index the site).
 * Line breaks and repeated spaces are folded into single spaces before validation.
 */
class UpdateWebsiteSeoRequest extends FormRequest
{
    /**
     * Authorization is the policy check in WebsiteSeoController.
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
        $website = $this->website();
        $codes = implode(',', array_map(static fn (Locale $locale): string => $locale->value, $website->languages()));
        $library = new ImageInWebsiteLibrary($website);

        $rules = [
            'index' => ['boolean'],
            'title' => ['array:'.$codes],
            'description' => ['array:'.$codes],
            'image' => ['array:'.$codes],
        ];

        foreach ($website->languages() as $locale) {
            $rules["title.{$locale->value}"] = ['nullable', 'string', 'max:'.SeoDefaults::TITLE_MAX];
            $rules["description.{$locale->value}"] = ['nullable', 'string', 'max:'.SeoDefaults::DESCRIPTION_MAX];
            $rules["image.{$locale->value}"] = ['nullable', 'string', $library];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = ['index' => __('seo.fields.index')];

        foreach ($this->website()->languages() as $locale) {
            $language = ' ('.$locale->nativeName().')';
            $names["title.{$locale->value}"] = __('seo.fields.title').$language;
            $names["description.{$locale->value}"] = __('seo.fields.description').$language;
            $names["image.{$locale->value}"] = __('seo.fields.image').$language;
        }

        return $names;
    }

    /**
     * The validated settings, one value per website language.
     *
     * @return array{index: bool, title: array<string, string>, description: array<string, string>, image: array<string, string|null>}
     */
    public function settings(): array
    {
        $settings = ['index' => $this->boolean('index'), 'title' => [], 'description' => [], 'image' => []];

        foreach ($this->website()->languages() as $locale) {
            $code = $locale->value;
            $settings['title'][$code] = (string) $this->input("title.{$code}", '');
            $settings['description'][$code] = (string) $this->input("description.{$code}", '');
            $image = $this->input("image.{$code}");
            $settings['image'][$code] = is_string($image) && $image !== '' ? $image : null;
        }

        return $settings;
    }

    protected function prepareForValidation(): void
    {
        $folded = [];

        foreach (['title', 'description'] as $key) {
            $values = $this->input($key);

            if (is_array($values)) {
                $folded[$key] = array_map(
                    static fn (mixed $value): mixed => is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', $value)) : $value,
                    $values,
                );
            }
        }

        $this->merge($folded);
    }

    private function website(): Website
    {
        $website = $this->route('website');

        abort_unless($website instanceof Website, 404);

        return $website;
    }
}
