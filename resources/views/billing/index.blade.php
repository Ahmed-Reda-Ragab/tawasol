{{--
    The billing page (S16-07): the plan with its status and dates, the usage meters, payments
    waiting for the money, the websites to choose before a downgrade, the payment history with
    receipts, and cancelling in a confirm dialog. Billing\Http\Controllers\BillingController.
--}}
<x-layouts::app help="plans-billing" :title="__('billing.title')" :breadcrumbs="[['label' => __('billing.title')]]">
    <x-slot:actions>
        <x-ui.button :href="route('billing.plans.index')" :variant="$summary->hasSubscription() ? 'secondary' : 'primary'">
            {{ $summary->hasSubscription() ? __('billing.index.change_plan') : __('billing.index.see_plans') }}
        </x-ui.button>
    </x-slot:actions>

    @include('billing.partials.founder-discount')

    <x-ui.card :title="__('billing.index.current')" data-current-plan>
        <x-slot:actions>
            @if ($summary->beta)
                <x-ui.badge color="brand">{{ __('billing.beta_plan') }}</x-ui.badge>
            @elseif ($summary->statusLabel)
                <x-ui.badge :color="$summary->statusColor ?? 'stone'">{{ $summary->statusLabel }}</x-ui.badge>
            @endif
        </x-slot:actions>

        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <p class="text-xl font-semibold text-stone-900">{{ $summary->planName }}</p>
                <p class="text-sm text-stone-700">{{ $statusLine }}</p>
                @if ($subscription && $subscription->givesPlan() && ! $subscription->isTrial())
                    <p class="text-sm text-stone-500">{{ __('billing.index.mode', ['mode' => $subscription->billing_mode->label()]) }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($subscription && in_array($subscription->status, [\App\Modules\Billing\Enums\SubscriptionStatus::Grace, \App\Modules\Billing\Enums\SubscriptionStatus::PastDue, \App\Modules\Billing\Enums\SubscriptionStatus::Canceled], true) && $subscription->givesPlan())
                    <x-ui.button :href="route('billing.plans.index', ['currency' => $subscription->currency, 'period' => $subscription->period_months])" size="sm">{{ __('billing.index.renew') }}</x-ui.button>
                @endif

                @if ($subscription && $subscription->isCancelable())
                    <x-ui.button variant="ghost" size="sm" x-data x-on:click="$dispatch('open-modal', 'cancel-subscription')">{{ __('billing.index.cancel') }}</x-ui.button>
                @endif
            </div>
        </div>
    </x-ui.card>

    @if ($choice)
        <div role="status" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <x-ui.icon name="warning" class="size-5" />
            <p class="flex-1 font-medium">{{ __('billing.index.downgrade_title') }}</p>
            <x-ui.button :href="route('billing.published-websites.edit')" variant="secondary" size="sm">{{ __('billing.index.downgrade_action') }}</x-ui.button>
        </div>
    @endif

    <x-billing.usage-card :manage="false" />

    @if ($pending->isNotEmpty())
        <x-ui.card :title="__('billing.index.pending_title')" data-pending-payments>
            <ul class="-my-2 divide-y divide-stone-100">
                @foreach ($pending as $payment)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-medium text-stone-900">{{ __('billing.index.pending_item', ['plan' => $payment->plan->getTranslation('name', app()->getLocale()), 'months' => trans_choice('billing.months', $payment->period_months), 'amount' => $format->money($payment->amount, $payment->currency)]) }}</span>
                            <span dir="ltr" class="text-start font-mono text-xs text-stone-500">{{ $payment->reference }}</span>
                        </div>
                        <x-ui.button :href="route('billing.payments.show', $payment)" variant="secondary" size="sm">{{ __('billing.index.pending_open') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    <section class="flex flex-col gap-3" aria-labelledby="payments-heading">
        <h2 id="payments-heading" class="text-base font-semibold text-stone-900">{{ __('billing.index.history') }}</h2>

        @if ($payments->isEmpty())
            <x-ui.empty-state icon="document-text" :title="__('billing.index.history_empty')" />
        @else
            <x-ui.table :caption="__('billing.index.history')">
                <x-slot:head>
                    <x-ui.table.th>{{ __('billing.index.date') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.index.plan') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.index.amount') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.index.status') }}</x-ui.table.th>
                    <x-ui.table.th><span class="sr-only">{{ __('billing.index.receipt') }}</span></x-ui.table.th>
                </x-slot:head>

                @foreach ($payments as $payment)
                    <tr>
                        <x-ui.table.td class="whitespace-nowrap">{{ $format->date($payment->paid_at ?? $payment->created_at ?? now()) }}</x-ui.table.td>
                        <x-ui.table.td>
                            <div class="flex flex-col">
                                <span class="font-medium text-stone-900">{{ $payment->plan->getTranslation('name', app()->getLocale()) }}</span>
                                <span class="text-xs text-stone-500">{{ trans_choice('billing.months', $payment->period_months) }}</span>
                            </div>
                        </x-ui.table.td>
                        <x-ui.table.td class="whitespace-nowrap">{{ $format->money($payment->amount, $payment->currency) }}</x-ui.table.td>
                        <x-ui.table.td><x-ui.badge :color="$payment->status->color()">{{ $payment->status->label() }}</x-ui.badge></x-ui.table.td>
                        <x-ui.table.td class="whitespace-nowrap text-end">
                            @if ($payment->isPaid() && $payment->receipt_number)
                                <a href="{{ route('billing.payments.receipt', $payment) }}" class="font-medium text-brand-700 hover:underline" target="_blank" rel="noopener">
                                    {{ __('billing.index.receipt') }} <span dir="ltr">{{ $payment->receipt_number }}</span>
                                </a>
                            @else
                                <a href="{{ route('billing.payments.show', $payment) }}" class="font-medium text-brand-700 hover:underline">{{ __('billing.index.details') }}</a>
                            @endif
                        </x-ui.table.td>
                    </tr>
                @endforeach
            </x-ui.table>

            {{ $payments->links() }}
        @endif
    </section>

    @if ($subscription && $subscription->isCancelable())
        <x-ui.modal name="cancel-subscription" :title="__('billing.index.cancel_title')">
            <div class="flex flex-col gap-3">
                <p>{{ __('billing.index.cancel_body', ['plan' => $summary->planName, 'date' => $subscription->current_period_end ? $format->date($subscription->current_period_end) : '', 'fallback' => $fallbackName]) }}</p>
                <p class="text-stone-500">{{ __('billing.index.cancel_safe') }}</p>
            </div>

            <form id="cancel-subscription-form" method="POST" action="{{ route('billing.subscription.destroy') }}">
                @csrf
                @method('DELETE')
            </form>

            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'cancel-subscription')">{{ __('billing.index.cancel_keep') }}</x-ui.button>
                <x-ui.button variant="danger" type="submit" form="cancel-subscription-form">{{ __('billing.index.cancel_confirm') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</x-layouts::app>
