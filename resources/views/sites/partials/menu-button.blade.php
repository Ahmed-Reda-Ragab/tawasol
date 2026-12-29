{{--
    The button that opens a theme header's menu panel (sites/partials/menu-panel). The header
    holds the Alpine state: x-data="{ open: false }", and Escape closes the panel and returns
    focus here (x-ref="toggle"). Below the theme's breakpoint in every header layout, and on
    every screen in the minimal one.

    $site (SiteContext); $class: the theme's classes for the button.
--}}
<button
    type="button"
    x-ref="toggle"
    x-on:click="open = ! open"
    aria-controls="site-menu"
    aria-expanded="false"
    x-bind:aria-expanded="open.toString()"
    data-menu-button
    class="{{ $class }}"
>
    <span class="sr-only" x-text="open ? @js(__('site.layout.close_menu', [], $site->locale->value)) : @js(__('site.layout.open_menu', [], $site->locale->value))">{{ __('site.layout.open_menu', [], $site->locale->value) }}</span>
    <x-ui.icon name="menu" class="size-5" x-show="! open" />
    <x-ui.icon name="x" class="size-5" x-show="open" x-cloak />
</button>
