{{--
    Choosing which websites stay published when the plan drops (S16-06, plan §9.3): the
    published websites, most recently published first, with the ones that would stay ticked.
    Nothing is deleted, and the websites that stay keep receiving leads.
    Billing\Http\Controllers\PublishedWebsitesController.
--}}
<x-layouts::app :title="__('billing.downgrade.title')" :breadcrumbs="[['label' => __('billing.title'), 'url' => route('billing.index')], ['label' => __('billing.downgrade.title')]]">
    @if ($choice === null)
        <x-ui.empty-state icon="check-circle" :title="__('billing.downgrade.none')">
            <x-ui.button :href="route('billing.index')" variant="secondary">{{ __('billing.checkout.back') }}</x-ui.button>
        </x-ui.empty-state>
    @else
        @php($selected = collect(old('websites', $kept))->map(fn ($id): string => (string) $id)->all())

        <x-ui.card>
            <div class="flex flex-col gap-2 text-sm text-stone-700">
                <p class="font-medium text-stone-900">{{ trans_choice('billing.downgrade.intro', $choice['limit'], ['date' => $format->date($choice['downgrade']->enforce_at), 'plan' => $planName, 'limit' => $format->number($choice['limit'])]) }}</p>
                <p>{{ __('billing.downgrade.safe') }}</p>
                <p>{{ __('billing.downgrade.leads') }}</p>
                <p class="text-stone-500">{{ $choice['downgrade']->chosen_at ? __('billing.downgrade.chosen', ['date' => $format->dateTime($choice['downgrade']->chosen_at)]) : __('billing.downgrade.default') }}</p>
            </div>
        </x-ui.card>

        <form method="POST" action="{{ route('billing.published-websites.update') }}" class="flex flex-col gap-4" data-keep-websites>
            @csrf
            @method('PUT')

            <fieldset class="flex flex-col gap-3" aria-describedby="websites-error">
                <legend class="mb-2 text-base font-semibold text-stone-900">{{ __('billing.downgrade.legend') }}</legend>

                @foreach ($choice['websites'] as $website)
                    <label class="flex items-start gap-3 rounded-xl border border-stone-200 bg-white p-4 shadow-xs has-checked:border-brand-600 has-checked:ring-1 has-checked:ring-brand-600">
                        <input type="checkbox" name="websites[]" value="{{ $website->id }}" @checked(in_array($website->id, $selected, true)) class="mt-1 size-4 shrink-0 rounded border-stone-300 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <span class="flex min-w-0 flex-col gap-0.5 text-sm">
                            <span class="font-medium text-stone-900" dir="auto">{{ $website->name }}</span>
                            <span class="truncate text-start text-stone-500" dir="ltr">{{ $website->host }}</span>
                            @if ($website->publishedAt)
                                <span class="text-xs text-stone-500">{{ __('billing.downgrade.published', ['date' => $format->date($website->publishedAt)]) }}</span>
                            @endif
                        </span>
                    </label>
                @endforeach

                @error('websites')
                    <p id="websites-error" class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button type="submit">{{ __('billing.downgrade.save') }}</x-ui.button>
                <a href="{{ route('billing.plans.index') }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('billing.downgrade.renew') }}</a>
            </div>
        </form>
    @endif
</x-layouts::app>
