{{--
    The language switcher of a theme's header (P2-09): a link to this page in each of the
    website's other languages, marked with hreflang, lang and dir so it is announced and
    indexed in its own language. resources/js/site/language.js keeps the visitor's place
    (the #anchor) when one is followed. Prints nothing for a website in one language.

    $languageLinks: list of ['locale' => Locale, 'url' => string]; $site (SiteContext);
    $linkClass: the theme's classes for a link; $class: classes for the list (optional).
--}}
@if (! empty($languageLinks))
    <nav aria-label="{{ __('site.language.label', [], $site->locale->value) }}" data-language-links @class([$class ?? 'flex items-center gap-2'])>
        @foreach ($languageLinks as $link)
            <a
                href="{{ $link['url'] }}"
                hreflang="{{ $link['locale']->value }}"
                lang="{{ $link['locale']->value }}"
                dir="{{ $link['locale']->direction() }}"
                data-language-link
                class="{{ $linkClass }}"
            ><x-ui.icon name="globe" class="size-4 shrink-0" />{{ $link['locale']->nativeName() }}</a>
        @endforeach
    </nav>
@endif
