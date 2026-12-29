{{--
    Billing for staff (S16-08): a search for a workspace or a payment, and the manual payments
    waiting for confirmation, oldest first, each with the form to mark it paid (reason required,
    audited). Billing\Http\Controllers\Admin\BillingController.
--}}
<x-layouts::admin :title="__('billing.admin.title')">
    @include('partials.admin.search', ['label' => __('billing.admin.search')])

    @if ($term !== '')
        <section class="flex flex-col gap-3" aria-labelledby="results-heading">
            <h2 id="results-heading" class="text-base font-semibold text-stone-900">{{ __('billing.admin.results') }}</h2>

            @if ($found->isEmpty() && ($workspaces === null || $workspaces->isEmpty()))
                <x-ui.empty-state icon="search" :title="__('billing.admin.no_results')" />
            @else
                <ul class="divide-y divide-stone-100 rounded-xl border border-stone-200 bg-white shadow-xs">
                    @foreach ($found as $payment)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div class="flex flex-col">
                                <span class="font-medium text-stone-900"><bdi>{{ $names[$payment->workspace_id] ?? __('billing.admin.workspace_gone') }}</bdi></span>
                                <span class="text-stone-500"><span dir="ltr">{{ $payment->receipt_number ?? $payment->reference }}</span> · {{ $format->money($payment->amount, $payment->currency) }} · {{ $payment->status->label() }}</span>
                            </div>
                            @if ($names[$payment->workspace_id] ?? null)
                                <x-ui.button :href="route('admin.billing.workspaces.show', $payment->workspace_id)" variant="secondary" size="sm">{{ __('billing.admin.open') }}</x-ui.button>
                            @endif
                        </li>
                    @endforeach
                    @foreach ($workspaces ?? [] as $workspace)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div class="flex flex-col">
                                <span class="font-medium text-stone-900"><bdi>{{ $workspace->name }}</bdi></span>
                                <span dir="ltr" class="text-start text-stone-500">{{ $workspace->ownerEmail }}</span>
                            </div>
                            <x-ui.button :href="route('admin.billing.workspaces.show', $workspace->id)" variant="secondary" size="sm">{{ __('billing.admin.open') }}</x-ui.button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    <section class="flex flex-col gap-3" aria-labelledby="pending-heading" data-pending-manual-payments>
        <h2 id="pending-heading" class="text-base font-semibold text-stone-900">{{ __('billing.admin.pending') }}</h2>

        @if ($pending->isEmpty())
            <x-ui.empty-state icon="check-circle" :title="__('billing.admin.pending_empty')" />
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($pending as $payment)
                    <li class="rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <dl class="grid flex-1 gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-stone-500">{{ __('billing.admin.workspace') }}</dt>
                                    <dd class="mt-1 font-medium text-stone-900">
                                        @if ($names[$payment->workspace_id] ?? null)
                                            <a href="{{ route('admin.billing.workspaces.show', $payment->workspace_id) }}" class="text-brand-700 hover:underline"><bdi>{{ $names[$payment->workspace_id] }}</bdi></a>
                                        @else
                                            {{ __('billing.admin.workspace_gone') }}
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-stone-500">{{ __('billing.admin.reference') }}</dt>
                                    <dd class="mt-1 text-start font-mono font-medium text-stone-900" dir="ltr">{{ $payment->reference }}</dd>
                                </div>
                                <div>
                                    <dt class="text-stone-500">{{ __('billing.admin.plan') }}</dt>
                                    <dd class="mt-1 text-stone-900">{{ $payment->plan->getTranslation('name', app()->getLocale()) }} · {{ trans_choice('billing.months', $payment->period_months) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-stone-500">{{ __('billing.admin.amount') }}</dt>
                                    <dd class="mt-1 font-medium text-stone-900"><bdi>{{ $format->money($payment->amount, $payment->currency) }}</bdi></dd>
                                </div>
                                <div>
                                    <dt class="text-stone-500">{{ __('billing.admin.created') }}</dt>
                                    <dd class="mt-1 text-stone-900">{{ $format->dateTime($payment->created_at ?? now()) }}</dd>
                                </div>
                            </dl>

                            @if ($names[$payment->workspace_id] ?? null)
                                <form method="POST" action="{{ route('admin.billing.payments.confirmation.store', $payment->id) }}" class="flex w-full flex-col gap-3 lg:w-80">
                                    @csrf
                                    <x-ui.textarea name="reason" :id="'reason-'.$payment->id" :label="__('billing.admin.reason')" :hint="__('billing.admin.reason_hint')" rows="2" dir="auto" required maxlength="255" />
                                    <div>
                                        <x-ui.button type="submit">{{ __('billing.admin.confirm') }}</x-ui.button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts::admin>
