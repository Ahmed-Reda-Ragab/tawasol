<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\Enums\SocialPlatform;
use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

/**
 * The profile form. The name is required in the workspace's default language;
 * everything else, and every other language, is optional.
 */
class UpdateProfileRequest extends FormRequest
{
    public const int MAX_SOCIAL_LINKS = 10;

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
            'social_links' => ['nullable', 'array', 'max:'.self::MAX_SOCIAL_LINKS],
            'social_links.*' => ['array:platform,url'],
            'social_links.*.platform' => ['required', Rule::enum(SocialPlatform::class)],
            'social_links.*.url' => ['required', 'string', 'max:255', 'url:https'],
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
            'social_links' => __('profile.social.field'),
            'social_links.*.platform' => __('profile.social.platform'),
            'social_links.*.url' => __('profile.social.url'),
        ];
    }

    /**
     * Each link must be on its platform's domain (any domain for a personal website).
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var array<int, array{platform?: mixed, url?: mixed}> $links */
                $links = (array) $this->input('social_links', []);

                foreach ($links as $index => $link) {
                    $platform = SocialPlatform::tryFrom((string) ($link['platform'] ?? ''));
                    $url = (string) ($link['url'] ?? '');

                    if ($platform !== null && $url !== '' && ! $validator->errors()->has("social_links.{$index}.url") && ! $platform->accepts($url)) {
                        $validator->errors()->add("social_links.{$index}.url", __('profile.social.wrong_domain', ['platform' => $platform->label()]));
                    }
                }
            },
        ];
    }

    /**
     * Rows left completely empty in the form are not links.
     */
    protected function prepareForValidation(): void
    {
        $links = $this->input('social_links');

        if (is_array($links)) {
            $this->merge(['social_links' => array_values(array_filter(
                $links,
                static fn (mixed $link): bool => is_array($link) && (filled($link['platform'] ?? null) || filled($link['url'] ?? null)),
            ))]);
        }
    }
}
