{{--
    The onboarding wizard (P2-12): the steps, then the current step's form in a card with
    Back and Continue, and "Skip for now" below. Plain forms, so it works without JavaScript.
    $step, $steps, $openable (steps that can be opened), $furthest, $back (a step or null),
    $progress, $website (null until the theme step generates it), plus the step's own data.
--}}
@use('App\Modules\Sites\Enums\OnboardingStep')

@php
    $count = count($steps);
    $submit = match ($step) {
        OnboardingStep::Theme => $website === null ? __('onboarding.steps.theme.submit') : __('onboarding.steps.theme.submit_again'),
        OnboardingStep::Publish => ($publication?->isLive && ! $publication->hasUnpublishedChanges) ? __('onboarding.continue') : __('onboarding.steps.publish.submit'),
        OnboardingStep::Share => __('onboarding.steps.share.submit'),
        default => __('onboarding.continue'),
    };
    $blocked = $step === OnboardingStep::Publish && ($publication === null || ($publication->report !== null && ! $publication->report->passes()));
@endphp

<x-layouts::app :title="__('onboarding.title')">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-8">
        <nav aria-label="{{ __('onboarding.steps_label') }}" class="flex flex-col gap-2 lg:sticky lg:top-6 lg:w-56 lg:shrink-0">
            <p class="text-sm font-medium text-stone-700 lg:hidden">
                {{ __('onboarding.progress', ['number' => $step->number(), 'count' => $count]) }} · {{ $step->label() }}
            </p>
            <div class="h-1.5 overflow-hidden rounded-full bg-stone-200 lg:hidden" aria-hidden="true">
                <div class="h-full rounded-full bg-brand-600" style="width: {{ (int) round($step->number() / $count * 100) }}%"></div>
            </div>

            <ol class="hidden flex-col gap-1 lg:flex">
                @foreach ($steps as $item)
                    @php
                        $isCurrent = $item === $step;
                        $isDone = $furthest->isAfter($item) || $progress->isFinished();
                    @endphp
                    <li>
                        @if (! $isCurrent && in_array($item, $openable, true))
                            <a href="{{ route('onboarding.show', $item) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-stone-700 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600">
                                @include('onboarding.partials.step-marker', ['item' => $item, 'isCurrent' => false, 'isDone' => $isDone])
                            </a>
                        @else
                            <span @if ($isCurrent) aria-current="step" @endif @class([
                                'flex items-center gap-3 rounded-lg px-3 py-2 text-sm',
                                'bg-brand-50 font-semibold text-brand-800' => $isCurrent,
                                'text-stone-400' => ! $isCurrent,
                            ])>
                                @include('onboarding.partials.step-marker', ['item' => $item, 'isCurrent' => $isCurrent, 'isDone' => $isDone])
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="flex min-w-0 flex-1 flex-col gap-4">
            <form method="POST" action="{{ route('onboarding.update', $step) }}">
                @csrf
                @method('PUT')

                <x-ui.card :title="__('onboarding.steps.'.$step->value.'.title')" :description="__('onboarding.steps.'.$step->value.'.intro')">
                    @include('onboarding.steps.'.$step->value)

                    <x-slot:footer>
                        @if ($back !== null)
                            <x-ui.button variant="secondary" :href="route('onboarding.show', $back)" icon="chevron-start">{{ __('onboarding.back') }}</x-ui.button>
                        @endif
                        <x-ui.button type="submit" :disabled="$blocked">{{ $submit }}</x-ui.button>
                    </x-slot:footer>
                </x-ui.card>
            </form>

            @unless ($progress->isFinished())
                <form method="POST" action="{{ route('onboarding.destroy') }}" class="flex flex-col items-start gap-1 sm:flex-row sm:items-center sm:gap-3">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="ghost" size="sm">{{ __('onboarding.skip') }}</x-ui.button>
                    <p class="text-sm text-stone-500">{{ __('onboarding.skip_hint') }}</p>
                </form>
            @endunless
        </div>
    </div>
</x-layouts::app>
