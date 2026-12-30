{{--
    The public pricing page (P4-12), mobile first: the currency and the period (monthly, 3 months,
    yearly, with the best saving shown), one card per public plan with its price, the saving
    against paying monthly and its button (sign-up, or the billing plans page when signed in),
    then what each plan includes. Plain links switch the currency and period, so it works
    without JavaScript. Billing\Http\Controllers\PricingController.
--}}
<x-layouts::marketing :title="__('pricing.title')" :description="__('pricing.description')">
    <div class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-12 sm:px-6 lg:py-20">
        <header class="mx-auto flex max-w-2xl flex-col items-center gap-4 text-center">
            <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{{ __('pricing.heading') }}</h1>
            <p class="text-lg text-pretty text-stone-600">{{ __('pricing.intro') }}</p>
            @if ($launchDiscount)
                <p class="rounded-full bg-emerald-50 px-4 py-1.5 text-sm font-semibold text-emerald-800" data-launch-discount>{{ $launchEndsAt ? __('pricing.launch_until', ['percent' => $launchDiscount, 'date' => $launchEndsAt]) : __('pricing.launch', ['percent' => $launchDiscount]) }}</p>
            @endif
        </header>

        <div class="flex flex-col items-center gap-4" data-price-options>
            <nav aria-label="{{ __('pricing.period') }}" class="inline-flex flex-wrap justify-center gap-1 rounded-xl border border-stone-200 bg-stone-50 p-1">
                @foreach ($periods as $months)
                    <a
                        href="{{ route('pricing', ['currency' => $currency, 'period' => $months]) }}"
                        @if ($months === $period) aria-current="true" @endif
                        @class(['inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium', 'bg-white text-stone-900 shadow-sm ring-1 ring-stone-200' => $months === $period, 'text-stone-600 hover:text-stone-900' => $months !== $period])
                        data-period="{{ $months }}"
                    >
                        {{ __('pricing.periods.'.$months) }}
                        @isset($savings[$months])
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">{{ __('pricing.save', ['percent' => $savings[$months]]) }}</span>
                        @endisset
                    </a>
                @endforeach
            </nav>

            <nav aria-label="{{ __('pricing.currency') }}" class="inline-flex gap-1 text-sm">
                @foreach ($currencies as $code)
                    <a
                        href="{{ route('pricing', ['currency' => $code, 'period' => $period]) }}"
                        @if ($code === $currency) aria-current="true" @endif
                        @class(['rounded-lg px-3 py-1.5 font-medium', 'bg-brand-50 text-brand-800' => $code === $currency, 'text-stone-600 hover:text-stone-900' => $code !== $currency])
                        data-currency="{{ $code }}"
                    >{{ __('billing.currencies.'.$code) }}</a>
                @endforeach
            </nav>
        </div>

        <div class="grid gap-5 md:grid-cols-3">
            @foreach ($plans as $plan)
                <section class="flex flex-col gap-5 rounded-2xl border border-stone-200 bg-white p-6 shadow-xs" data-plan="{{ $plan['key'] }}" aria-labelledby="pricing-{{ $plan['key'] }}">
                    <div class="flex flex-col gap-1">
                        <h2 id="pricing-{{ $plan['key'] }}" class="text-xl font-semibold text-stone-900">{{ $plan['name'] }}</h2>
                        <p class="text-sm text-stone-600">{{ __('billing.plans.'.$plan['key'].'.tagline') }}</p>
                    </div>

                    <div class="flex min-h-24 flex-col gap-1">
                        @if ($plan['free'])
                            <p class="text-3xl font-bold text-stone-900">{{ __('pricing.free_price') }}</p>
                            <p class="text-sm text-stone-500">{{ __('pricing.free_note') }}</p>
                        @elseif ($plan['price'] !== null)
                            <p class="text-3xl font-bold text-stone-900" data-price><bdi>{{ $plan['price'] }}</bdi></p>
                            @if ($plan['listPrice'] !== null)
                                <p class="text-sm text-stone-500" data-list-price><span class="sr-only">{{ __('billing.plans_page.list_price') }}</span> <s><bdi>{{ $plan['listPrice'] }}</bdi></s></p>
                            @endif
                            <p class="text-sm text-stone-500">{{ __('pricing.for_months', ['months' => trans_choice('billing.months', $period)]) }}</p>
                            @if ($plan['monthly'] !== null)
                                <p class="text-xs text-stone-500">{{ __('pricing.per_month', ['amount' => $plan['monthly']]) }}</p>
                            @endif
                            @if ($plan['saving'] !== null)
                                <p class="w-fit rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700" data-saving>{{ __('pricing.saving', ['percent' => $plan['saving']]) }}</p>
                            @endif
                        @else
                            <p class="text-sm text-stone-500">{{ __('pricing.not_sold') }}</p>
                        @endif
                    </div>

                    <ul class="flex flex-1 flex-col gap-2 text-sm">
                        @foreach ($rows as $row)
                            @php($value = $row['values'][$plan['key']] ?? null)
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

                    @if ($signedIn)
                        <a href="{{ route('billing.plans.index', ['currency' => $currency, 'period' => $period]) }}" class="inline-flex w-full items-center justify-center rounded-xl border border-stone-300 bg-white px-5 py-3 text-sm font-semibold text-stone-800 hover:bg-stone-50" data-plan-action>{{ __('pricing.see_plans') }}</a>
                    @elseif ($plan['sold'])
                        <a href="{{ route('register') }}" @class(['inline-flex w-full items-center justify-center rounded-xl px-5 py-3 text-sm font-semibold', 'border border-stone-300 bg-white text-stone-800 hover:bg-stone-50' => $plan['free'], 'bg-brand-700 text-white shadow-sm hover:bg-brand-800' => ! $plan['free']]) data-plan-action>
                            {{ $plan['free'] ? __('pricing.start_free') : __('pricing.choose', ['plan' => $plan['name']]) }}
                        </a>
                    @endif
                </section>
            @endforeach
        </div>

        <ul class="mx-auto flex max-w-3xl flex-col gap-2 text-sm text-stone-600">
            @foreach (['leads', 'payment', 'downgrade', 'launch_prices'] as $note)
                <li class="flex items-start gap-2">
                    <x-ui.icon name="info" class="mt-0.5 size-4 shrink-0 text-stone-400" />
                    <span>{{ __('pricing.notes.'.$note) }}</span>
                </li>
            @endforeach
        </ul>

        <section class="flex flex-col gap-4" aria-labelledby="pricing-compare">
            <h2 id="pricing-compare" class="text-xl font-semibold text-stone-900">{{ __('pricing.compare') }}</h2>
            <x-ui.table :caption="__('pricing.compare')" data-plan-comparison>
                <x-slot:head>
                    <x-ui.table.th><span class="sr-only">{{ __('pricing.compare') }}</span></x-ui.table.th>
                    @foreach ($plans as $plan)
                        <x-ui.table.th>{{ $plan['name'] }}</x-ui.table.th>
                    @endforeach
                </x-slot:head>

                @foreach ($rows as $row)
                    <tr>
                        <x-ui.table.td class="font-medium text-stone-900">{{ $row['label'] }}</x-ui.table.td>
                        @foreach ($plans as $plan)
                            @php($value = $row['values'][$plan['key']] ?? null)
                            <x-ui.table.td @class(['whitespace-nowrap', 'text-stone-400' => $value && ! $value['included']])>{{ $value['text'] ?? '—' }}</x-ui.table.td>
                        @endforeach
                    </tr>
                @endforeach
            </x-ui.table>
        </section>

        <p class="text-center text-sm text-stone-600">
            {{ __('pricing.questions') }}
            <a href="{{ route('help.show', 'plans-billing') }}" class="font-medium text-brand-700 hover:underline">{{ __('pricing.help_link') }}</a>
        </p>
    </div>
</x-layouts::marketing>
