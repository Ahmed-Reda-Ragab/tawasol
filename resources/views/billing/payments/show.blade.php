{{--
    One payment (S16-07). Pending: how to pay it — the manual methods with the reference code
    to quote, or the gateway's payment page. Paid: when, with the receipt. Failed: try again.
    Billing\Http\Controllers\PaymentController.
--}}
@php($planName = $payment->plan->getTranslation('name', app()->getLocale()))

<x-layouts::app :title="__('billing.checkout.title', ['reference' => $payment->reference])" :breadcrumbs="[['label' => __('billing.title'), 'url' => route('billing.index')], ['label' => $payment->reference]]">
    <x-ui.card :title="__('billing.checkout.summary', ['plan' => $planName, 'months' => trans_choice('billing.months', $payment->period_months)])">
        <x-slot:actions>
            <x-ui.badge :color="$payment->status->color()">{{ $payment->status->label() }}</x-ui.badge>
        </x-slot:actions>

        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-stone-500">{{ __('billing.checkout.amount') }}</dt>
                <dd class="mt-1 text-lg font-semibold text-stone-900"><bdi>{{ $format->money($payment->amount, $payment->currency) }}</bdi></dd>
                @if ($payment->list_amount !== null && $payment->discount_percent !== null)
                    <dd class="mt-1 text-xs text-stone-500" data-discounted-price>{{ __('billing.checkout.list_price', ['amount' => $format->money($payment->list_amount, $payment->currency), 'percent' => $format->number($payment->discount_percent)]) }}</dd>
                @endif
            </div>
            <div>
                <dt class="text-stone-500">{{ __('billing.checkout.reference') }}</dt>
                <dd class="mt-1 text-start font-mono text-lg font-semibold text-stone-900" dir="ltr" data-reference>{{ $payment->reference }}</dd>
            </div>
        </dl>
    </x-ui.card>

    @if ($payment->isPending() && $session)
        @if ($session->redirectUrl)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-stone-700">{{ __('billing.checkout.redirecting') }}</p>
                    <x-ui.button :href="$session->redirectUrl">{{ __('billing.checkout.how') }}</x-ui.button>
                </div>
            </x-ui.card>
        @else
            <x-ui.card :title="__('billing.checkout.how')" :description="__('billing.checkout.reference_hint')" data-payment-instructions>
                <ul class="-my-2 divide-y divide-stone-100">
                    @foreach ($session->instructions as $method => $text)
                        <li class="flex flex-col gap-1 py-3 text-sm">
                            <span class="font-medium text-stone-900">{{ __('billing.checkout.methods.'.$method) }}</span>
                            <span class="text-stone-700" dir="auto">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
                <x-slot:footer>
                    <p class="me-auto text-sm text-stone-600">{{ __('billing.checkout.after') }}</p>
                </x-slot:footer>
            </x-ui.card>
        @endif
    @elseif ($payment->isPaid())
        <div role="status" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-ui.icon name="check-circle" class="size-5" />
            <p class="flex-1">{{ __('billing.checkout.paid', ['date' => $format->date($payment->paid_at ?? now())]) }}</p>
            @if ($payment->receipt_number)
                <x-ui.button :href="route('billing.payments.receipt', $payment)" variant="secondary" size="sm" target="_blank" rel="noopener">{{ __('billing.index.receipt') }} <span dir="ltr">{{ $payment->receipt_number }}</span></x-ui.button>
            @endif
        </div>
    @else
        <div role="alert" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <x-ui.icon name="warning" class="size-5" />
            <p class="flex-1">{{ __('billing.checkout.failed') }}</p>
            <x-ui.button :href="route('billing.plans.index', ['currency' => $payment->currency, 'period' => $payment->period_months])" variant="secondary" size="sm">{{ __('billing.checkout.try_again') }}</x-ui.button>
        </div>
    @endif

    <div>
        <x-ui.button :href="route('billing.index')" variant="ghost" icon="chevron-start">{{ __('billing.checkout.back') }}</x-ui.button>
    </div>
</x-layouts::app>
