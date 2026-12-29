{{--
    The moment a plan limit or feature is hit (S16-05): what the plan allows, the plan that
    offers more, and a link to the plans page, instead of a bare refusal. The flash messages
    draw it when a redirect carries session('upgrade'); pages may place it themselves.
    $prompts comes from the Billing module's view composer (BillingViews::prompt()).

    <x-billing.upgrade-prompt entitlement="websites.max" />
--}}
@props([
    'entitlement',
])

@php($prompt = $prompts->prompt($entitlement))

<div {{ $attributes->class('flex flex-wrap items-center gap-x-4 gap-y-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900') }} role="alert" data-upgrade-prompt="{{ $entitlement }}">
    <x-ui.icon name="sparkles" class="size-5" />
    <p class="min-w-0 flex-1">{{ $prompt['message'] }}</p>
    <x-ui.button :href="$prompt['url']" size="sm">{{ $prompt['action'] }}</x-ui.button>
</div>
