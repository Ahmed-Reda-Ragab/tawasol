{{--
    The public email and phone the owner chose to show on the contact section.
    $content, $site, $linkClass.

    Each link keeps its left-to-right text but only as wide as it, so it sits on the
    start side of an Arabic page with the rest; a long address wraps instead of overflowing.
--}}
@php
    $email = ($content['show_email'] ?? false) ? $site->profile?->publicEmail : null;
    $phone = ($content['show_phone'] ?? false) ? $site->profile?->publicPhone : null;
@endphp

@if ($email || $phone)
    <div class="flex flex-col gap-3">
        <p class="text-sm opacity-70">{{ __('site.contact.direct', [], $site->locale->value) }}</p>
        <div class="flex flex-col gap-2">
            @if ($email)
                <a href="mailto:{{ $email }}" dir="ltr" class="w-fit max-w-full wrap-anywhere {{ $linkClass }}">{{ $email }}</a>
            @endif
            @if ($phone)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" dir="ltr" class="w-fit max-w-full wrap-anywhere {{ $linkClass }}">{{ $phone }}</a>
            @endif
        </div>
    </div>
@endif
