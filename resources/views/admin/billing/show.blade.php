{{--
    One workspace's billing for staff (S16-08): its plan now, every subscription and payment,
    and the forms to grant or extend a plan, start a trial, or confirm a pending manual
    payment. Each needs a reason, kept in the audit log.
    Billing\Http\Controllers\Admin\WorkspaceBillingController.
--}}
<x-layouts::admin
    :title="$workspace->name"
    :breadcrumbs="[['label' => __('billing.admin.title'), 'url' => route('admin.billing.index')], ['label' => $workspace->name]]"
>
    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <x-ui.card :title="__('billing.admin.current')" class="lg:col-span-2" data-admin-current-plan>
            <x-slot:actions>
                @if ($summary->beta)
                    <x-ui.badge color="brand">{{ __('billing.beta_plan') }}</x-ui.badge>
                @elseif ($summary->statusLabel)
                    <x-ui.badge :color="$summary->statusColor ?? 'stone'">{{ $summary->statusLabel }}</x-ui.badge>
                @endif
            </x-slot:actions>

            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-stone-500">{{ __('billing.admin.plan') }}</dt>
                    <dd class="mt-1 font-medium text-stone-900">{{ __('billing.admin.on_plan', ['plan' => $summary->planName]) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('billing.admin.ends') }}</dt>
                    <dd class="mt-1 text-stone-900">{{ $summary->endsAt ? $format->date($summary->endsAt) : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('billing.admin.owner') }}</dt>
                    <dd class="mt-1 flex flex-col">
                        @if ($owner)
                            <bdi class="font-medium text-stone-900">{{ $owner->name }}</bdi>
                            <span dir="ltr" class="text-start text-stone-600">{{ $owner->email }}</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        <div class="flex flex-col gap-6">
            <x-ui.card :title="__('billing.admin.grant_title')" :description="__('billing.admin.grant_intro')">
                <form method="POST" action="{{ route('admin.billing.workspaces.grant.store', $workspace->id) }}" class="flex flex-col gap-4" data-grant-form>
                    @csrf
                    <x-ui.select name="plan" :label="__('billing.admin.grant_plan')" :options="$plans->mapWithKeys(fn ($plan): array => [$plan->key => $plan->getTranslation('name', app()->getLocale())])->all()" :value="$summary->plan" required />
                    <x-ui.input name="months" type="number" :label="__('billing.admin.grant_months')" value="1" min="1" max="36" required />
                    <x-ui.textarea name="reason" id="grant-reason" :label="__('billing.admin.reason')" :hint="__('billing.admin.reason_hint')" rows="2" dir="auto" required maxlength="255" />
                    <div>
                        <x-ui.button type="submit">{{ __('billing.admin.grant') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card :title="__('billing.admin.trial_title')" :description="__('billing.admin.trial_intro', ['plan' => $trialPlan, 'days' => $trialDays])">
                <form method="POST" action="{{ route('admin.billing.workspaces.trial.store', $workspace->id) }}" class="flex flex-col gap-4" data-trial-form>
                    @csrf
                    <x-ui.textarea name="reason" id="trial-reason" :label="__('billing.admin.reason')" :hint="__('billing.admin.reason_hint')" rows="2" dir="auto" required maxlength="255" />
                    <div>
                        <x-ui.button type="submit" variant="secondary">{{ __('billing.admin.trial') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>

    <section class="flex flex-col gap-3" aria-labelledby="payments-heading">
        <h2 id="payments-heading" class="text-base font-semibold text-stone-900">{{ __('billing.admin.payments') }}</h2>

        @if ($payments->isEmpty())
            <p class="text-sm text-stone-500">{{ __('billing.admin.payments_empty') }}</p>
        @else
            <x-ui.table :caption="__('billing.admin.payments')">
                <x-slot:head>
                    <x-ui.table.th>{{ __('billing.admin.created') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.plan') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.amount') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.reference') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.status') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.receipt') }}</x-ui.table.th>
                </x-slot:head>

                @foreach ($payments as $payment)
                    <tr>
                        <x-ui.table.td class="whitespace-nowrap">{{ $format->dateTime($payment->created_at ?? now()) }}</x-ui.table.td>
                        <x-ui.table.td>{{ $payment->plan->getTranslation('name', app()->getLocale()) }} · {{ trans_choice('billing.months', $payment->period_months) }}</x-ui.table.td>
                        <x-ui.table.td class="whitespace-nowrap">{{ $format->money($payment->amount, $payment->currency) }}</x-ui.table.td>
                        <x-ui.table.td><span dir="ltr" class="font-mono">{{ $payment->reference }}</span></x-ui.table.td>
                        <x-ui.table.td>
                            <div class="flex flex-col items-start gap-1">
                                <x-ui.badge :color="$payment->status->color()">{{ $payment->status->label() }}</x-ui.badge>
                                <span class="text-xs text-stone-500">{{ __('billing.gateways.'.$payment->gateway) }}</span>
                            </div>
                        </x-ui.table.td>
                        <x-ui.table.td>
                            @if ($payment->receipt_number)
                                <span dir="ltr" class="font-mono">{{ $payment->receipt_number }}</span>
                            @elseif ($payment->isPending() && $payment->gateway === \App\Modules\Billing\Gateways\ManualGateway::KEY)
                                <form method="POST" action="{{ route('admin.billing.payments.confirmation.store', $payment->id) }}" class="flex min-w-60 flex-col gap-2">
                                    @csrf
                                    <x-ui.input name="reason" :id="'reason-'.$payment->id" :label="__('billing.admin.reason')" required maxlength="255" dir="auto" />
                                    <div>
                                        <x-ui.button type="submit" size="sm">{{ __('billing.admin.confirm') }}</x-ui.button>
                                    </div>
                                </form>
                            @else
                                —
                            @endif
                        </x-ui.table.td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="subscriptions-heading">
        <h2 id="subscriptions-heading" class="text-base font-semibold text-stone-900">{{ __('billing.admin.subscriptions') }}</h2>

        @if ($subscriptions->isEmpty())
            <p class="text-sm text-stone-500">{{ __('billing.admin.subscriptions_empty') }}</p>
        @else
            <x-ui.table :caption="__('billing.admin.subscriptions')">
                <x-slot:head>
                    <x-ui.table.th>{{ __('billing.admin.plan') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.status') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.mode') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.started') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.ends') }}</x-ui.table.th>
                    <x-ui.table.th>{{ __('billing.admin.ended') }}</x-ui.table.th>
                </x-slot:head>

                @foreach ($subscriptions as $subscription)
                    <tr>
                        <x-ui.table.td class="font-medium text-stone-900">{{ $subscription->plan->getTranslation('name', app()->getLocale()) }}</x-ui.table.td>
                        <x-ui.table.td><x-ui.badge :color="$subscription->status->color()">{{ $subscription->status->label() }}</x-ui.badge></x-ui.table.td>
                        <x-ui.table.td>{{ $subscription->billing_mode->label() }}</x-ui.table.td>
                        <x-ui.table.td class="whitespace-nowrap">{{ $subscription->current_period_start ? $format->date($subscription->current_period_start) : '—' }}</x-ui.table.td>
                        <x-ui.table.td class="whitespace-nowrap">{{ ($end = \App\Modules\Billing\Services\EloquentSubscriptions::endOf($subscription)) ? $format->date($end) : '—' }}</x-ui.table.td>
                        <x-ui.table.td class="whitespace-nowrap">{{ $subscription->ended_at ? $format->date($subscription->ended_at) : '—' }}</x-ui.table.td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </section>
</x-layouts::admin>
