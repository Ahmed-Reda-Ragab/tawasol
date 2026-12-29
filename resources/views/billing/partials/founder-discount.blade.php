{{--
    The founder discount (P4-14, Billing\Services\FounderDiscounts) on the billing and plans
    pages, when the workspace has one. $founderDiscount: array{percent: int, endsAt: CarbonImmutable}|null.
--}}
@if ($founderDiscount ?? null)
    <div class="flex items-start gap-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900" data-founder-discount>
        <x-ui.icon name="sparkles" class="size-5 shrink-0 text-brand-600" />
        <p>
            <span class="font-semibold">{{ __('billing.founder.title') }}:</span>
            {{ __('billing.founder.body', ['percent' => $format->number($founderDiscount['percent']), 'date' => $format->date($founderDiscount['endsAt'])]) }}
        </p>
    </div>
@endif
