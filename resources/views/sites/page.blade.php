{{--
    A rendered website page: the theme's fonts, CSS bundle and validated CSS variables,
    then the theme's layout arranging the rendered sections.

    $theme (Theme), $site (SiteContext), $sections (list<RenderedSection>),
    $websiteName (string), $previewBar (array|null, see sites/partials/preview-bar).

    A published page (P1-10) also passes $seo (PageSeo: title, meta, canonical, hreflang,
    JSON-LD; sites/partials/seo) and $languageLinks (the page in its other language,
    sites/partials/language-switch). Without them, as in the preview, only a title is printed.

    The layout gets $nav, the sections shown in the menu as ['anchor' => …, 'label' => …],
    and $hasContact, true when a contact section is shown (its first one is anchored at #contact).

    $editorFrame (bool, the editor's embedded draft preview only) marks <html> with
    data-editor-frame, so resources/js/site/preview.js accepts the editor's live preview.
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
    $hasContact = collect($sections)->contains(fn ($section): bool => $section->type === 'contact');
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
        @fonts($theme->fontAliases())
        <style>{!! $theme->cssVariables() !!}</style>
        @vite([$theme->stylesheet(), 'resources/js/site.js'])
    </head>
    <body class="min-h-screen bg-page font-body text-ink antialiased">
        @if ($previewBar)
            @include('sites.partials.preview-bar', $previewBar)
        @endif

        @include('sites.themes.'.$theme->key.'.layout', [
            'sections' => $sections,
            'site' => $site,
            'siteName' => $siteName,
            'nav' => $nav,
            'hasContact' => $hasContact,
        ])

        @if (! empty($languageLinks))
            @include('sites.partials.language-switch', ['languageLinks' => $languageLinks, 'site' => $site])
        @endif
    </body>
</html>
