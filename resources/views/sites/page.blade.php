{{--
    A rendered website page: the theme's fonts, CSS bundle and validated CSS variables,
    then the theme's layout arranging the rendered sections.

    $theme (Theme), $site (SiteContext), $sections (list<RenderedSection>),
    $websiteName (string), $previewBar (array|null, see sites/partials/preview-bar).

    A published page (P1-10) also passes $seo (PageSeo: title, meta, canonical, hreflang,
    JSON-LD, icons; sites/partials/seo) and $reportUrl, the "Report this site" form on the app's
    address (sites/partials/report-link, P1-21), and $madeWithUrl, where the "Made with Tawasol" badge
    leads, or null on a plan with branding.remove (P4-04). Without them, as in the preview, only a title is printed.

    $languageLinks (optional): the page in the website's other languages, as
    ['locale' => Locale, 'url' => string]; every theme layout puts them in its header (P2-09).

    $headerAction (HeaderAction) is the owner's choice for the header's main button (P1-45,
    websites.settings.header_action); contact when not given.

    The layout gets $nav, the sections shown in the menu as ['anchor' => …, 'label' => …],
    and $headerButton (HeaderButton|null): the main button, to the chosen section, else the
    contact section, else none (x-sites.header-button draws it). It also gets the theme's page
    chrome (P2-08): $header (HeaderLayout), $stickyHeader (bool) and $footer (FooterLayout), and
    $languageLinks. The body carries data-header, data-header-sticky and data-buttons, which
    resources/css/sites/_section.css reads (anchor offsets, button style).

    $editorFrame (bool, the editor's embedded draft preview only) marks <html> with
    data-editor-frame, so resources/js/site/preview.js accepts the editor's live preview.

    Every page opens with a skip link to the content: each theme layout's <main id="top"> (P2-15).
    The fonts come from SiteFonts, which preloads only the files of the page language's script.
--}}
@php
    $language = $site->locale->value;
    $siteName = $site->profile?->name ?? $websiteName;
    $pageTitle = filled($site->profile?->headline) ? $siteName.' · '.$site->profile->headline : $siteName;
    $nav = collect($sections)
        ->filter(fn ($section): bool => $section->inMenu)
        ->map(fn ($section): array => ['anchor' => $section->anchor, 'label' => filled($section->menuLabel) ? $section->menuLabel : $section->type])
        ->values()
        ->all();
    $headerButton = \App\Modules\Sites\DTOs\HeaderButton::choose($headerAction ?? \App\Modules\Sites\Enums\HeaderAction::Contact, $sections, $site->locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $language }}" dir="{{ $site->locale->direction() }}"@if ($site->preview && ! empty($editorFrame)){{ ' data-editor-frame' }}@endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @if ($site->preview)
            <meta name="robots" content="noindex, nofollow">
        @endif
        @isset($seo)
            @include('sites.partials.seo', ['seo' => $seo])
        @else
            <title>{{ $pageTitle }}</title>
        @endisset
        {{ app(\App\Modules\Sites\Services\SiteFonts::class)->tags($theme, $site->locale) }}
        <style>{!! $theme->cssVariables() !!}</style>
        @vite([$theme->stylesheet(), 'resources/js/site.js'])
        @if (collect($sections)->contains(fn ($section): bool => str_contains($section->html->toHtml(), 'class="cf-turnstile"')))
            <script src="{{ \App\Modules\Sites\Services\Turnstile::SCRIPT }}" async defer></script>
        @endif
    </head>
    <body class="min-h-screen bg-page font-body text-ink antialiased" data-header="{{ $theme->header->value }}" data-header-sticky="{{ $theme->stickyHeader ? 'on' : 'off' }}" data-buttons="{{ $theme->buttons->value }}">
        <a href="#top" data-skip-link class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-site focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-on-primary">{{ __('site.layout.skip', [], $language) }}</a>

        @if ($previewBar)
            @include('sites.partials.preview-bar', $previewBar)
        @endif

        @include('sites.themes.'.$theme->key.'.layout', [
            'sections' => $sections,
            'site' => $site,
            'siteName' => $siteName,
            'nav' => $nav,
            'headerButton' => $headerButton,
            'header' => $theme->header,
            'stickyHeader' => $theme->stickyHeader,
            'footer' => $theme->footer,
            'languageLinks' => $languageLinks ?? [],
        ])

        @isset($reportUrl)
            @include('sites.partials.report-link', ['reportUrl' => $reportUrl, 'madeWithUrl' => $madeWithUrl ?? null, 'site' => $site])
        @endisset
    </body>
</html>
