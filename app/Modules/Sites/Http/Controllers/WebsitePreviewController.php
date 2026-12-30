<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Services\SiteThemeResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The owner's view of a website's draft (P1-06): signed in, inside the website's
 * workspace, never indexed or cached.
 *
 * ?lang= picks one of the website's languages, ?theme= tries another theme on the
 * same content (in the style saved for that theme), and ?embed=1 drops the owner's bar
 * (for the editor's frame, the theme gallery's thumbnails and the style panel) and lets
 * the editor swap a section in while the owner types (data-editor-frame, P2-01).
 *
 * The header's language switcher (P2-09) leads to the same preview in the other language,
 * keeping ?embed and ?theme.
 *
 * ?style[…] shows unsaved style overrides (the style panel's live preview) in place of
 * the saved ones. They pass Theme::withOverrides() like saved ones, and an invalid part
 * is skipped, so nothing unchecked reaches the page's CSS. A query string has no booleans,
 * so style[sticky_header] arrives as 1 or 0 and is read as one here.
 */
class WebsitePreviewController extends Controller
{
    public function __invoke(Request $request, Website $website, SectionRenderer $renderer, ProfileReader $profiles, SiteThemeResolver $themes): Response
    {
        Gate::authorize('view', $website);

        $languages = $website->languages();
        $locale = Locale::tryFrom($request->string('lang')->toString());
        $locale = in_array($locale, $languages, true) ? $locale : $languages[0];

        $current = $themes->base($website);
        $theme = $themes->for(
            $website,
            $request->string('theme')->toString() ?: null,
            $request->has('style') ? $this->pendingStyle($request->query('style')) : null,
        );

        $home = $website->pages()->with('sections')->first();
        $site = new SiteContext($locale, $profiles->current($locale), preview: true, appointments: AppointmentSettings::fromSettings($website->settings)->enabled, websiteId: $website->id);

        return response()
            ->view('sites.page', [
                'theme' => $theme,
                'site' => $site,
                'websiteName' => $website->name,
                'sections' => $renderer->renderSections($theme->key, $home->sections ?? [], $site),
                'headerAction' => HeaderAction::fromSettings($website->settings),
                'editorFrame' => $request->boolean('embed'),
                'languageLinks' => array_values(array_map(
                    static fn (Locale $language): array => [
                        'locale' => $language,
                        'url' => route('websites.preview', array_filter([
                            'website' => $website,
                            'lang' => $language->value,
                            'embed' => $request->boolean('embed') ? 1 : null,
                            'theme' => $theme->key !== $current->key ? $theme->key : null,
                        ])),
                    ],
                    array_filter($languages, static fn (Locale $language): bool => $language !== $locale),
                )),
                'previewBar' => $request->boolean('embed') ? null : [
                    'website' => $website,
                    'languages' => $languages,
                    'locale' => $locale,
                    'theme' => $theme,
                    'currentTheme' => $current,
                ],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }

    /**
     * The style panel's unsaved choices, with the sticky header as a boolean (anything but 1
     * or 0 stays as sent, so withOverrides() refuses it and the part is skipped).
     *
     * @return array<string, mixed>
     */
    private function pendingStyle(mixed $style): array
    {
        if (! is_array($style)) {
            return [];
        }

        if (array_key_exists('sticky_header', $style) && in_array($style['sticky_header'], ['0', '1'], true)) {
            $style['sticky_header'] = $style['sticky_header'] === '1';
        }

        return $style;
    }
}
