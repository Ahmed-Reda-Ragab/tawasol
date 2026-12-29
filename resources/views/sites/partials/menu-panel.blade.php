{{--
    The menu panel a theme header opens with its menu button (sites/partials/menu-button):
    the menu links and the main button, then the language links. A menu link closes it.

    $nav, $headerButton (HeaderButton|null), $site, $languageLinks; the theme's classes:
    $panelClass (the panel, shown below the header), $linkClass (a menu link) and
    $buttonClass (the main button).
--}}
<div id="site-menu" x-show="open" x-cloak x-transition.opacity class="{{ $panelClass }}">
    @if ($nav !== [] || $headerButton)
        <nav aria-label="{{ __('site.layout.menu', [], $site->locale->value) }}" class="mx-auto flex max-w-6xl flex-col gap-1 px-6 py-4">
            @foreach ($nav as $item)
                <a href="#{{ $item['anchor'] }}" x-on:click="open = false" dir="auto" class="{{ $linkClass }}">{{ $item['label'] }}</a>
            @endforeach

            @if ($headerButton)
                <x-sites.header-button :button="$headerButton" :site="$site" x-on:click="open = false" class="{{ $buttonClass }}" />
            @endif
        </nav>
    @endif

    @include('sites.partials.language-links', [
        'languageLinks' => $languageLinks,
        'site' => $site,
        'class' => 'mx-auto flex max-w-6xl flex-wrap gap-2 border-t border-line px-6 py-4',
        'linkClass' => 'inline-flex items-center gap-2 rounded-site px-3 py-2 text-sm font-medium text-muted transition hover:bg-surface hover:text-ink',
    ])
</div>
