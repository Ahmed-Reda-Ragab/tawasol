<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Enums\ButtonStyle;
use App\Modules\Sites\Enums\FooterLayout;
use App\Modules\Sites\Enums\HeaderLayout;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteThemeResolver;
use App\Support\Color\Contrast;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The style panel (P1-08) for the website's current theme:
 *
 * - palette: "default" (the theme's colours), one of the theme's palettes, or "custom" with
 *   colors.primary and colors.accent as #rrggbb;
 * - font_pair: "default" (the theme's fonts) or one of the theme's font pairs;
 * - radius: sharp, soft or round;
 * - header (start, centered or minimal), sticky_header (a boolean), footer (simple or columns)
 *   and buttons (solid, outline or pill), the page chrome of P2-08. The panel always sends
 *   them; a request without one keeps the theme's default for it.
 *
 * Custom colours must stay readable: text on the primary at least 4.5:1 (with on-primary
 * white or near-black, whichever is better) and the accent at least 3:1 on the page background.
 */
class UpdateWebsiteStyleRequest extends FormRequest
{
    private const string HEX = '/^#[0-9a-fA-F]{6}$/D';

    /**
     * Authorization is the policy check in WebsiteStyleController.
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
        $theme = $this->theme();

        return [
            'palette' => ['required', 'string', Rule::in(['default', 'custom', ...array_keys($theme->palettes)])],
            'colors' => ['exclude_unless:palette,custom', 'required', 'array:primary,accent'],
            'colors.primary' => ['exclude_unless:palette,custom', 'required', 'string', 'regex:'.self::HEX],
            'colors.accent' => ['exclude_unless:palette,custom', 'required', 'string', 'regex:'.self::HEX],
            'font_pair' => ['required', 'string', Rule::in(['default', ...array_keys($theme->fontPairs)])],
            'radius' => ['required', 'string', Rule::in(Theme::RADII)],
            'header' => ['sometimes', 'required', 'string', Rule::enum(HeaderLayout::class)],
            'sticky_header' => ['sometimes', 'required', 'boolean'],
            'footer' => ['sometimes', 'required', 'string', Rule::enum(FooterLayout::class)],
            'buttons' => ['sometimes', 'required', 'string', Rule::enum(ButtonStyle::class)],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('palette') !== 'custom' || $validator->errors()->hasAny(['palette', 'colors', 'colors.primary', 'colors.accent'])) {
                    return;
                }

                $styled = $this->theme()->withOverrides(['colors' => [
                    'primary' => (string) $this->input('colors.primary'),
                    'accent' => (string) $this->input('colors.accent'),
                ]]);

                if ($styled->onPrimaryContrast() < Contrast::AA_TEXT) {
                    $validator->errors()->add('colors.primary', __('style.validation.primary_contrast', [
                        'ratio' => self::ratio($styled->onPrimaryContrast()),
                    ]));
                }

                if ($styled->accentContrast() < Contrast::AA_GRAPHICS) {
                    $validator->errors()->add('colors.accent', __('style.validation.accent_contrast', [
                        'ratio' => self::ratio($styled->accentContrast()),
                    ]));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'colors.primary.regex' => __('style.validation.hex'),
            'colors.accent.regex' => __('style.validation.hex'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'palette' => __('style.fields.palette'),
            'colors' => __('style.fields.colors'),
            'colors.primary' => __('style.fields.primary'),
            'colors.accent' => __('style.fields.accent'),
            'font_pair' => __('style.fields.font_pair'),
            'radius' => __('style.fields.radius'),
            'header' => __('style.fields.header'),
            'sticky_header' => __('style.fields.sticky_header'),
            'footer' => __('style.fields.footer'),
            'buttons' => __('style.fields.buttons'),
        ];
    }

    /**
     * The validated choices as the overrides to store: only what differs from the theme's
     * defaults, so choosing every default leaves nothing.
     *
     * @return array{palette?: string, colors?: array{primary: string, accent: string}, font_pair?: string, radius?: string, header?: string, sticky_header?: bool, footer?: string, buttons?: string}
     */
    public function overrides(): array
    {
        $theme = $this->theme();
        $palette = $this->string('palette')->toString();
        $fontPair = $this->string('font_pair')->toString();
        $radius = $this->string('radius')->toString();
        $overrides = [];

        if ($palette === 'custom') {
            $overrides['colors'] = [
                'primary' => strtolower($this->string('colors.primary')->toString()),
                'accent' => strtolower($this->string('colors.accent')->toString()),
            ];
        } elseif ($palette !== 'default') {
            $overrides['palette'] = $palette;
        }

        if ($fontPair !== 'default' && $theme->fontPairs[$fontPair] !== $theme->fonts) {
            $overrides['font_pair'] = $fontPair;
        }

        if ($radius !== $theme->radiusName()) {
            $overrides['radius'] = $radius;
        }

        $chrome = $theme->chrome();

        foreach (['header', 'footer', 'buttons'] as $part) {
            if ($this->has($part) && $this->string($part)->toString() !== $chrome[$part]) {
                $overrides[$part] = $this->string($part)->toString();
            }
        }

        if ($this->has('sticky_header') && $this->boolean('sticky_header') !== $chrome['sticky_header']) {
            $overrides['sticky_header'] = $this->boolean('sticky_header');
        }

        return $overrides;
    }

    /**
     * The website's current theme, with its own defaults.
     */
    public function theme(): Theme
    {
        return app(SiteThemeResolver::class)->base($this->website());
    }

    /**
     * A ratio as the owner reads it, rounded down so a failing one never shows as passing: 4.49.
     */
    private static function ratio(float $ratio): string
    {
        return number_format(floor($ratio * 100) / 100, 2);
    }

    private function website(): Website
    {
        $website = $this->route('website');

        return $website instanceof Website ? $website : abort(404);
    }
}
