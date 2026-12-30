{{--
    The plans page (S16-07), mobile first: the currency and period to price in, one card per
    public plan (read from the plans tables) with its price and checkout button, the free
    trial while the workspace may start it, the launch or founder discount, and what
    each plan includes, translated.
    Billing\Http\Controllers\PlanController.
--}}
<x-layouts::app help="plans-billing" :title="__('billing.plans_page.title')" :breadcrumbs="[['label' => __('billing.title'), 'url' => route('billing.index')], ['label' => __('billing.plans_page.title')]]">
    <p class="max-w-3xl text-sm text-stone-600">{{ __('billing.plans_page.intro') }}</p>

    @include('billing.partials.founder-discount')

    @if ($trialPlan)
        <x-ui.card data-trial>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h2 class="text-base font-semibold text-stone-900">{{ __('billing.plans_page.trial_title', ['plan' => $trialPlan->getTranslation('name', app()->getLocale()), 'days' => $format->number($trialDays)]) }}</h2>
                    <p class="text-sm text-stone-600">{{ __('billing.plans_page.trial_body', ['fallback' => $fallbackName]) }}</p>
                </div>
                <form method="POST" action="{{ route('billing.trial.store') }}">
                    @csrf
                    <x-ui.button type="submit" icon="sparkles">{{ __('billing.plans_page.trial_action') }}</x-ui.button>
                </form>
            </div>
        </x-ui.card>
    @endif

    <form method="GET" action="{{ route('billing.plans.index') }}" class="flex flex-wrap items-end gap-3" data-price-options>
        <div class="w-full sm:w-56">
            <x-ui.select name="currency" :label="__('billing.plans_page.currency')" :options="collect($currencies)->mapWithKeys(fn (string $code): array => [$code => __('billing.currencies.'.$code)])->all()" :value="$currency" x-data x-on:change="$el.form.requestSubmit()" />
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select name="period" :label="__('billing.plans_page.period')" :options="collect($periods)->mapWithKeys(fn (int $months): array => [$months => trans_choice('billing.months', $months)])->all()" :value="$period" x-data x-on:change="$el.form.requestSubmit()" />
        </div>
        <noscript><x-ui.button type="submit" variant="secondary">{{ __('billing.plans_page.show') }}</x-ui.button></noscript>
    </form>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($plans as $plan)
            @php
                $price = $plan->prices->first(fn ($price): bool => $price->active && $price->currency === $currency && $price->period_months === $period);
                $amount = $price ? \App\Modules\Billing\Services\Discounts::apply($price->amount, $discountPercent) : null;
                $isCurrent = $plan->key === $currentPlan;
                $isFree = $plan->prices->where('active', true)->isEmpty();
                $planName = $plan->getTranslation('name', app()->getLocale());
            @endphp
            <section @class(['flex flex-col gap-4 rounded-xl border bg-white p-5 shadow-xs', 'border-brand-600 ring-1 ring-brand-600' => $isCurrent, 'border-stone-200' => ! $isCurrent]) data-plan="{{ $plan->key }}" aria-labelledby="plan-{{ $plan->key }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <h2 id="plan-{{ $plan->key }}" class="text-lg font-semibold text-stone-900">{{ $planName }}</h2>
                        <p class="text-sm text-stone-600">{{ __('billing.plans.'.$plan->key.'.tagline') }}</p>
                    </div>
                    @if ($isCurrent)
                        <x-ui.badge color="brand">{{ __('billing.plans_page.current') }}</x-ui.badge>
                    @endif
                </div>

                <div class="flex flex-col gap-0.5">
                    @if ($isFree)
                        <p class="text-2xl font-semibold text-stone-900">{{ __('billing.plans_page.free_price') }}</p>
                    @elseif ($price)
                        <p class="text-2xl font-semibold text-stone-900"><bdi>{{ $format->money($amount, $price->currency) }}</bdi></p>
                        @if ($discountPercent)
                            <p class="text-sm text-stone-500" data-list-price><span class="sr-only">{{ __('billing.plans_page.list_price') }}</span> <s><bdi>{{ $format->money($price->amount, $price->currency) }}</bdi></s></p>
                        @endif
                        <p class="text-sm text-stone-500">{{ __('billing.plans_page.for_months', ['months' => trans_choice('billing.months', $period)]) }}</p>
                        @if ($period > 1)
                            <p class="text-xs text-stone-500">{{ __('billing.plans_page.per_month', ['amount' => $format->money(intdiv($amount, $period), $price->currency)]) }}</p>
                        @endif
                    @else
                        <p class="text-sm text-stone-500">{{ __('billing.plans_page.not_sold') }}</p>
                    @endif
                </div>

                <ul class="flex flex-1 flex-col gap-2 text-sm">
                    @foreach ($rows as $row)
                        @php($value = $row['values'][$plan->key] ?? null)
                        @if ($value && $value['included'])
                            <li class="flex items-start gap-2 text-stone-700">
                                <x-ui.icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-brand-600" />
                                @if ($row['kind'] === 'limit')
                                    <span>{{ $row['label'] }}: <span class="font-medium text-stone-900">{{ $value['text'] }}</span></span>
                                @else
                                    <span>{{ $row['label'] }}</span>
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>

                @if (! $isFree && $price)
                    <form method="POST" action="{{ route('billing.checkout.store') }}">
                        @csrf
                        <input type="hidden" name="plan" value="{{ $plan->key }}">
                        <input type="hidden" name="currency" value="{{ $currency }}">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <x-ui.button type="submit" class="w-full" :variant="$isCurrent ? 'secondary' : 'primary'">
                            {{ $isCurrent && $subscription ? __('billing.plans_page.renew', ['plan' => $planName]) : __('billing.plans_page.choose', ['plan' => $planName]) }}
                        </x-ui.button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>

    <div class="flex flex-col gap-1 text-sm text-stone-500">
        @if ($subscription)
            <p>{{ __('billing.plans_page.switch_note') }}</p>
        @endif
        @if ($manual)
            <p>{{ __('billing.plans_page.manual_note') }}</p>
        @endif
    </div>

    <section class="flex flex-col gap-3" aria-labelledby="compare-heading">
        <h2 id="compare-heading" class="text-base font-semibold text-stone-900">{{ __('billing.plans_page.compare') }}</h2>

        <x-ui.table :caption="__('billing.plans_page.compare')" data-plan-comparison>
            <x-slot:head>
                <x-ui.table.th><span class="sr-only">{{ __('billing.plans_page.compare') }}</span></x-ui.table.th>
                @foreach ($plans as $plan)
                    <x-ui.table.th>{{ $plan->getTranslation('name', app()->getLocale()) }}</x-ui.table.th>
                @endforeach
            </x-slot:head>

            @foreach ($rows as $row)
                <tr>
                    <x-ui.table.td class="font-medium text-stone-900">{{ $row['label'] }}</x-ui.table.td>
                    @foreach ($plans as $plan)
                        @php($value = $row['values'][$plan->key] ?? null)
                        <x-ui.table.td @class(['whitespace-nowrap', 'text-stone-400' => $value && ! $value['included']])>{{ $value['text'] ?? '—' }}</x-ui.table.td>
                    @endforeach
                </tr>
            @endforeach
        </x-ui.table>
    </section>
</x-layouts::app>
