<x-layouts::app :title="__('nav.dashboard')">
    <x-ui.card>
        <div class="flex flex-col gap-1">
            <p class="text-lg font-semibold text-stone-900">{{ __('dashboard.greeting', ['name' => auth()->user()->name]) }}</p>
            <p class="text-sm text-stone-600">{{ __('dashboard.workspace', ['workspace' => $workspace->name]) }}</p>
        </div>
    </x-ui.card>

    @if ($onboarding !== null)
        <section class="flex flex-col gap-4 rounded-xl border border-brand-200 bg-brand-50 p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="onboarding-title">
            <div class="flex items-start gap-3">
                <div class="rounded-full bg-white p-2 text-brand-700 shadow-xs">
                    <x-ui.icon name="sparkles" class="size-5" />
                </div>
                <div class="flex flex-col gap-1">
                    @if ($onboarding->started)
                        <h2 id="onboarding-title" class="text-base font-semibold text-stone-900">{{ __('onboarding.dashboard.continue_title') }}</h2>
                        <p class="text-sm text-stone-600">{{ __('onboarding.dashboard.continue_description', ['number' => $onboarding->stepNumber, 'count' => $onboarding->stepCount, 'step' => $onboarding->stepLabel]) }}</p>
                    @else
                        <h2 id="onboarding-title" class="text-base font-semibold text-stone-900">{{ __('onboarding.dashboard.title') }}</h2>
                        <p class="text-sm text-stone-600">{{ __('onboarding.dashboard.description') }}</p>
                    @endif
                </div>
            </div>
            <x-ui.button :href="route('onboarding.index')" icon="arrow-end" class="shrink-0">
                {{ $onboarding->started ? __('onboarding.dashboard.continue') : __('onboarding.dashboard.start') }}
            </x-ui.button>
        </section>
    @endif

    <x-ui.empty-state
        icon="globe"
        :title="__('dashboard.empty.title')"
        :description="__('dashboard.empty.description')"
    />
</x-layouts::app>
