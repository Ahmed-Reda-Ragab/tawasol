<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Enums\Locale;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Rules\ImageInWebsiteLibrary;
use App\Modules\Sites\Services\SeoDefaults;
use Illuminate\Foundation\Http\FormRequest;

/**
 * SEO settings (P1-24, P2-09), per website language: title[ar] (at most 120 characters;
 * the page warns beyond 60), description[ar] (at most 320; warns beyond 160) and image[ar]
 * (a uuid from this website's library, or empty for the profile photo); plus index (search
 * engines may index the site), favicon (a library uuid, or empty for none) and
 * google_site_verification (Search Console's token: letters, digits, "-" and "_" only).
 *
 * Line breaks and repeated spaces are folded into single spaces before validation. A whole
 * verification meta tag pasted from Search Console is reduced to its content value first.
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
            'favicon' => ['nullable', 'string', $library],
            'google_site_verification' => ['nullable', 'string', 'max:100', 'regex:'.SeoDefaults::VERIFICATION_PATTERN],
        ];

        foreach ($website->languages() as $locale) {
            $rules["title.{$locale->value}"] = ['nullable', 'string', 'max:'.SeoDefaults::TITLE_LIMIT];
            $rules["description.{$locale->value}"] = ['nullable', 'string', 'max:'.SeoDefaults::DESCRIPTION_LIMIT];
            $rules["image.{$locale->value}"] = ['nullable', 'string', $library];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'google_site_verification.regex' => __('seo.validation.verification'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [
            'index' => __('seo.fields.index'),
            'favicon' => __('seo.fields.favicon'),
            'google_site_verification' => __('seo.fields.verification'),
        ];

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
     * @return array{index: bool, title: array<string, string>, description: array<string, string>, image: array<string, string|null>, favicon: string|null, google_site_verification: string|null}
     */
    public function settings(): array
    {
        $settings = [
            'index' => $this->boolean('index'),
            'title' => [],
            'description' => [],
            'image' => [],
            'favicon' => $this->filledString('favicon'),
            'google_site_verification' => $this->filledString('google_site_verification'),
        ];

        foreach ($this->website()->languages() as $locale) {
            $code = $locale->value;
            $settings['title'][$code] = (string) $this->input("title.{$code}", '');
            $settings['description'][$code] = (string) $this->input("description.{$code}", '');
            $settings['image'][$code] = $this->filledString("image.{$code}");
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

        $token = $this->input('google_site_verification');

        if (is_string($token)) {
            $folded['google_site_verification'] = self::verificationToken($token);
        }

        $this->merge($folded);
    }

    /**
     * The token as typed, trimmed, or the content value of a pasted
     * <meta name="google-site-verification" content="…"> tag.
     */
    private static function verificationToken(string $input): string
    {
        $input = trim($input);

        if (preg_match('/^<meta\s[^>]*name=["\']google-site-verification["\'][^>]*>$/i', $input) === 1
            && preg_match('/\scontent=["\']([^"\']*)["\']/i', $input, $content) === 1) {
            return trim($content[1]);
        }

        return $input;
    }

    private function filledString(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function website(): Website
    {
        $website = $this->route('website');

        abort_unless($website instanceof Website, 404);

        return $website;
    }
}
