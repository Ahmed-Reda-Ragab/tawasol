{{--
    The main button in a theme's header (P1-45): a link to a section of the page, or to WhatsApp
    (opened in a new tab and counted like the WhatsApp section's own button).

    <x-sites.header-button :button="$headerButton" :site="$site" class="…" />
    <x-sites.header-button :button="$headerButton" :site="$site" class="…">{{ $headerButton->label }} <x-ui.icon … /></x-sites.header-button>

    Props: button (HeaderButton), site (SiteContext). Without a slot it shows the button's label.
--}}
@props([
    'button',
    'site',
])

@if ($button->opensWhatsApp())
    <x-sites.whatsapp-link :href="$button->href" :section-id="$button->sectionId" :site="$site" data-header-action="{{ $button->action->value }}" {{ $attributes }}>
        @if ($slot->isEmpty())
            <span dir="auto">{{ $button->label }}</span>
        @else
            {{ $slot }}
        @endif
    </x-sites.whatsapp-link>
@else
    <a href="{{ $button->href }}" data-header-action="{{ $button->action->value }}" {{ $attributes }}>
        @if ($slot->isEmpty())
            {{ $button->label }}
        @else
            {{ $slot }}
        @endif
    </a>
@endif
