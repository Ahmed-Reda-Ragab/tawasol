{{--
    On a published page in two languages: a link to the same page in the other language,
    floating at the bottom inline-end corner so it fits every theme layout.
    $languageLinks: list of ['locale' => Locale, 'url' => string]; $site (SiteContext).
--}}
<nav aria-label="{{ __('site.language.label', [], $site->locale->value) }}" data-language-switch class="fixed bottom-4 end-4 z-50 flex gap-2">
    @foreach ($languageLinks as $link)
        <a
            href="{{ $link['url'] }}"
            hreflang="{{ $link['locale']->value }}"
            lang="{{ $link['locale']->value }}"
            dir="{{ $link['locale']->direction() }}"
            class="inline-flex items-center rounded-full border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-lg transition hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >{{ $link['locale']->nativeName() }}</a>
    @endforeach
</nav>
