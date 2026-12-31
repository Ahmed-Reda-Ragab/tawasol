{{--
    How long a plan takes and what can be added to it (S25), in the cards and the table.
    Nothing is printed for a plan that has neither. $plan from PricingSection::viewData · $locale
--}}
@if ($plan['delivery'] !== null)
    <span class="flex items-center gap-2 text-sm text-muted" data-plan="delivery">
        <x-ui.icon name="clock" class="size-4 shrink-0" />
        {{ $plan['delivery'] }}
    </span>
@endif
@if ($plan['addons'] !== [])
    <span class="flex flex-col gap-1.5 text-sm" data-plan="addons">
        <span class="font-semibold">{{ __('site.pricing.addons', [], $locale) }}</span>
        @foreach ($plan['addons'] as $addon)
            <span class="flex items-baseline justify-between gap-3 text-muted">
                <span dir="auto">{{ $addon->name }}</span>
                <bdi class="shrink-0">+{{ $addon->price }}</bdi>
            </span>
        @endforeach
    </span>
@endif
