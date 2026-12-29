{{--
    One step in the wizard's list: its number, or a check once done, and its name.
    $item (OnboardingStep), $isCurrent, $isDone.
--}}
<span @class([
    'flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums',
    'bg-brand-600 text-white' => $isCurrent,
    'bg-emerald-100 text-emerald-700' => ! $isCurrent && $isDone,
    'bg-stone-100 text-stone-500' => ! $isCurrent && ! $isDone,
])>
    @if ($isDone && ! $isCurrent)
        <x-ui.icon name="check-circle" class="size-4" />
    @else
        {{ $item->number() }}
    @endif
</span>
<span>{{ $item->label() }}</span>
@if ($isCurrent)
    <span class="sr-only">({{ __('onboarding.step_current') }})</span>
@elseif ($isDone)
    <span class="sr-only">({{ __('onboarding.step_done') }})</span>
@endif
