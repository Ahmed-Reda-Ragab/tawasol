{{--
    The fake gateway's payment page (S16-04), local work only. Pay and Fail post a signed
    webhook event to /billing/webhooks/fake, as a real gateway's servers would, then come
    back to the payment. Billing\Http\Controllers\FakeCheckoutController.
--}}
<x-layouts::app :title="__('billing.fake.title')" :breadcrumbs="[['label' => __('billing.title'), 'url' => route('billing.index')], ['label' => __('billing.fake.title')]]">
    <x-ui.card
        :title="__('billing.checkout.summary', ['plan' => $payment->plan->getTranslation('name', app()->getLocale()), 'months' => trans_choice('billing.months', $payment->period_months)])"
        :description="__('billing.fake.intro')"
        data-fake-checkout
    >
        <div
            class="flex flex-wrap items-center gap-3"
            x-data="{
                sending: false,
                async send(body, signature) {
                    this.sending = true;
                    await fetch(@js($webhookUrl), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', [@js($header)]: signature },
                        body: body,
                    });
                    window.location.assign(@js(route('billing.payments.show', $payment)));
                },
            }"
        >
            <button type="button" x-bind:disabled="sending" x-on:click="send(@js($pay['body']), @js($pay['signature']))" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50">{{ __('billing.fake.pay', ['amount' => $format->money($payment->amount, $payment->currency)]) }}</button>
            <button type="button" x-bind:disabled="sending" x-on:click="send(@js($fail['body']), @js($fail['signature']))" class="inline-flex items-center justify-center gap-2 rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-xs hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50">{{ __('billing.fake.fail') }}</button>
            <span x-cloak x-show="sending" class="text-sm text-stone-500">{{ __('billing.fake.sending') }}</span>
        </div>
    </x-ui.card>
</x-layouts::app>
