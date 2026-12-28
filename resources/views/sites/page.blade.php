{{--
    A rendered website page: the theme's fonts, CSS bundle and validated CSS variables,
    then the theme's layout arranging the rendered sections.

    $theme (Theme), $site (SiteContext), $sections (list<RenderedSection>),
    $websiteName (string), $previewBar (array|null, see sites/partials/preview-bar).

    The layout gets $nav, the sections shown in the menu as ['anchor' => …, 'label' => …],
    and $hasContact, true when a contact section is shown (its first one is anchored at #contact).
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
<html lang="{{ $language }}" dir="{{ $site->locale->direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @if ($site->preview)
            <meta name="robots" content="noindex, nofollow">
        @endif
        <title>{{ $pageTitle }}</title>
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
    </body>
</html>
