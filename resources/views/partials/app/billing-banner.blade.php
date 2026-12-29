{{--
    What the owner must know about billing on every dashboard page (S16-06): websites to choose
    before a downgrade unpublishes some, a failed renewal, or a grace period that is running.
    $billingBanner comes from the Billing module's view composer (BillingServiceProvider).
--}}
@if ($billingBanner ?? null)
    <div role="status" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" data-billing-banner>
        <x-ui.icon name="credit-card" class="size-5" />
        <p class="flex-1">{{ $billingBanner['message'] }}</p>
        <a href="{{ $billingBanner['url'] }}" class="font-medium underline underline-offset-2 hover:text-amber-950 focus-visible:outline-2 focus-visible:outline-amber-700">{{ $billingBanner['action'] }}</a>
    </div>
@endif
