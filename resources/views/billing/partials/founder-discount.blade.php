{{--
    The discount that applies (Billing\Services\Discounts) on the billing and plans pages: the
    founder discount (P4-14) when it is the bigger one, else the launch discount (Q11).
    $founderDiscount: array{percent: int, endsAt: CarbonImmutable}|null, $launchDiscount: int|null,
    $launchEndsAt: CarbonImmutable|null.
--}}
@if ($founderDiscount ?? null)
    <div class="flex items-start gap-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900" data-founder-discount>
        <x-ui.icon name="sparkles" class="size-5 shrink-0 text-brand-600" />
        <p>
            <span class="font-semibold">{{ __('billing.founder.title') }}:</span>
            {{ __('billing.founder.body', ['percent' => $format->number($founderDiscount['percent']), 'date' => $format->date($founderDiscount['endsAt'])]) }}
        </p>
    </div>
@elseif ($launchDiscount ?? null)
    <div class="flex items-start gap-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900" data-launch-discount>
        <x-ui.icon name="sparkles" class="size-5 shrink-0 text-brand-600" />
        <p>
            <span class="font-semibold">{{ __('billing.launch.title') }}:</span>
            {{ $launchEndsAt ? __('billing.launch.body_until', ['percent' => $format->number($launchDiscount), 'date' => $format->date($launchEndsAt)]) : __('billing.launch.body', ['percent' => $format->number($launchDiscount)]) }}
        </p>
    </div>
@endif
