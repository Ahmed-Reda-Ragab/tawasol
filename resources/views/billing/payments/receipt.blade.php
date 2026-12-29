{{--
    A paid payment's receipt (S16-07): a page of its own, laid out for printing or saving as a
    PDF from the browser (no PDF library). Billing\Http\Controllers\PaymentReceiptController.
--}}
@php
    $locale = \App\Enums\Locale::current();
    $planName = $payment->plan->getTranslation('name', $locale->value);
    $title = __('billing.receipt.title', ['number' => $payment->receipt_number]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}" class="bg-stone-100 print:bg-white">
    <head>
        @include('partials.head', ['title' => $title, 'noindex' => true])
    </head>
    <body class="font-sans text-stone-900 antialiased">
        <main class="mx-auto flex max-w-2xl flex-col gap-6 px-4 py-8 print:max-w-none print:p-0" data-receipt>
            <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
                <a href="{{ route('billing.index') }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('billing.checkout.back') }}</a>
                <div x-data>
                    <x-ui.button x-on:click="window.print()" variant="secondary">{{ __('billing.receipt.print') }}</x-ui.button>
                </div>
            </div>

            <article class="flex flex-col gap-8 rounded-xl border border-stone-200 bg-white p-6 shadow-xs sm:p-10 print:border-0 print:p-0 print:shadow-none">
                <header class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <p class="text-lg font-semibold">{{ __('billing.receipt.issuer') }}</p>
                        <h1 class="text-2xl font-semibold text-stone-900">{{ __('billing.receipt.heading') }}</h1>
                    </div>
                    <dl class="flex flex-col gap-2 text-sm">
                        <div class="flex gap-2">
                            <dt class="text-stone-500">{{ __('billing.receipt.number') }}</dt>
                            <dd class="font-mono font-medium" dir="ltr">{{ $payment->receipt_number }}</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="text-stone-500">{{ __('billing.receipt.date') }}</dt>
                            <dd class="font-medium">{{ $format->date($payment->paid_at ?? now()) }}</dd>
                        </div>
                    </dl>
                </header>

                <section class="flex flex-col gap-1 text-sm">
                    <h2 class="text-stone-500">{{ __('billing.receipt.billed_to') }}</h2>
                    <p class="font-medium" dir="auto">{{ $workspace->name }}</p>
                    @if ($owner)
                        <p dir="auto">{{ $owner->name }}</p>
                        <p dir="ltr" class="text-start text-stone-600">{{ $owner->email }}</p>
                    @endif
                </section>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-300 text-stone-500">
                            <th scope="col" class="py-2 text-start font-medium">{{ __('billing.receipt.description') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ __('billing.receipt.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-stone-200">
                            <td class="py-3">{{ __('billing.receipt.line', ['plan' => $planName, 'months' => trans_choice('billing.months', $payment->period_months)]) }}</td>
                            <td class="py-3 text-end whitespace-nowrap"><bdi>{{ $format->money($payment->amount, $payment->currency) }}</bdi></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row" class="py-3 text-start font-semibold">{{ __('billing.receipt.total') }}</th>
                            <td class="py-3 text-end text-base font-semibold whitespace-nowrap"><bdi>{{ $format->money($payment->amount, $payment->currency) }}</bdi></td>
                        </tr>
                    </tfoot>
                </table>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-stone-500">{{ __('billing.receipt.method') }}</dt>
                        <dd class="mt-1">{{ __('billing.gateways.'.$payment->gateway) }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">{{ __('billing.receipt.reference') }}</dt>
                        <dd class="mt-1 text-start font-mono" dir="ltr">{{ $payment->reference }}</dd>
                    </div>
                </dl>

                <p class="text-sm text-stone-600">{{ __('billing.receipt.thanks') }}</p>
            </article>
        </main>
    </body>
</html>
