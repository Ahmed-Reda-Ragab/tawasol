{{--
    A link to an address the owner typed in a URL field (a button's link). The address was
    checked when it was saved; it is checked again here, so content saved before a rule
    change can never print a javascript: or data: link. An empty or refused address prints nothing.

    <x-sites.link :href="$content['button_url'] ?? null" class="…">{{ $content['button_label'] }}</x-sites.link>
--}}
@props([
    'href' => null,
])

@php
    $url = is_string($href) && \App\Modules\Sites\DTOs\Fields\UrlField::isAllowed($href) ? trim($href) : null;
@endphp

@if ($url !== null)
    <a href="{{ $url }}" {{ $attributes }}>{{ $slot }}</a>
@endif
