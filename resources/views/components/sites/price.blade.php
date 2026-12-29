{{--
    The price of one pricing plan (P2-05), from PricingSection::viewData: "Starting at" above
    the amount, "/ hour" after it, or "On request" alone. The amount is formatted in the page
    language by the catalog and kept in a <bdi>, so its digits and currency stay in order
    inside Arabic text.

    <x-sites.price :plan="$plan" :locale="$site->locale->value" />
    <x-sites.price :plan="$plan" :locale="…" size="sm" class="items-end" />   in the table

    size: lg (default, the cards) or sm (the table).
--}}
@props([
    'plan',
    'locale',
    'size' => 'lg',
])

@php
    $large = $size !== 'sm';
@endphp

<div {{ $attributes->class('flex flex-col gap-1') }}>
    @if ($plan['amount'] !== null)
        @if ($plan['basis'] === \App\Modules\Catalog\DTOs\ServiceCard::STARTING_AT)
            <span class="text-sm text-muted">{{ __('site.pricing.starting_at', [], $locale) }}</span>
        @endif
        <span class="flex flex-wrap items-baseline gap-x-1.5">
            <bdi @class(['font-heading font-bold wrap-anywhere text-ink', 'text-3xl' => $large, 'text-lg' => ! $large])>{{ $plan['amount'] }}</bdi>
            @if ($plan['basis'] === \App\Modules\Catalog\DTOs\ServiceCard::HOURLY)
                <span class="text-sm text-muted">{{ __('site.pricing.per_hour', [], $locale) }}</span>
            @endif
        </span>
    @else
        <span @class(['font-heading font-bold text-ink', 'text-2xl' => $large, 'text-base' => ! $large])>{{ $plan['basis'] === \App\Modules\Catalog\DTOs\ServiceCard::ON_REQUEST ? __('site.pricing.on_request', [], $locale) : $plan['price'] }}</span>
    @endif
</div>
