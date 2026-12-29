{{--
    "Items to show", in the Content tab of a section that shows items kept elsewhere
    (ChoosesItems: the profile's experience, projects…): every item or only the chosen
    ones, and how many at most. Saved with the rest of the form as binding[mode],
    binding[ids][] and binding[limit] (UpdateSectionRequest). Without JavaScript the
    item list always shows; with it, only while "Only the items I choose" is on.

    A chosen item that is gone from the profile is no longer offered; when none of the
    chosen items is left, the form offers every item again.
    Needs $selected (PageSection), $selectedType (ChoosesItems) and $website.
--}}
@php
    $chooser = $selectedType;
    $choices = $chooser->itemChoices(\App\Enums\Locale::tryFrom(app()->getLocale()) ?? $website->default_locale);
    $offered = array_map(static fn (\App\Modules\Sites\DTOs\ItemChoice $choice): string => $choice->id, $choices);
    $chosen = array_values(array_intersect($chooser->chosenIds($selected->binding) ?? [], $offered));
    $mode = $chosen === [] ? \App\Modules\Sites\Contracts\ChoosesItems::ALL : \App\Modules\Sites\Contracts\ChoosesItems::CHOSEN;
    $limit = $chooser->limit($selected->binding);
    $listName = $chooser->itemsName();
    $radio = 'size-4 shrink-0 border-stone-300 text-brand-600 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600';
@endphp

<section class="mt-6 flex flex-col gap-5 border-t border-stone-200 pt-6" aria-labelledby="items-title" data-items-chooser x-data="{ mode: @js($mode) }">
    <div class="flex flex-col gap-1">
        <h3 id="items-title" class="text-sm font-semibold text-stone-900">{{ __('editor.binding.title') }}</h3>
        <p class="text-sm text-stone-500">{{ __('editor.binding.intro', ['list' => $listName]) }}</p>
    </div>

    @if ($choices === [])
        <div class="flex flex-col items-start gap-2 rounded-lg border border-dashed border-stone-300 bg-stone-50 px-4 py-3 text-sm text-stone-600">
            <p>{{ __('editor.binding.empty') }}</p>
            <a href="{{ route($chooser->itemsRoute()) }}" class="font-medium text-brand-700 underline-offset-2 hover:underline">{{ __('editor.binding.manage', ['list' => $listName]) }}</a>
        </div>
        <input type="hidden" name="binding[mode]" value="{{ \App\Modules\Sites\Contracts\ChoosesItems::ALL }}">
        <input type="hidden" name="binding[limit]" value="{{ $limit }}">
    @else
        <div data-field="binding.mode" class="flex flex-col gap-1.5">
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1 text-sm font-medium text-stone-800">{{ __('editor.binding.mode') }}</legend>
                @foreach ([\App\Modules\Sites\Contracts\ChoosesItems::ALL, \App\Modules\Sites\Contracts\ChoosesItems::CHOSEN] as $option)
                    <label class="flex items-center gap-3 text-sm text-stone-800">
                        <input type="radio" name="binding[mode]" value="{{ $option }}" x-model="mode" class="{{ $radio }}" @checked($mode === $option) @if ($loop->first) data-field-focus @endif>
                        {{ __('editor.binding.'.$option) }}
                    </label>
                @endforeach
            </fieldset>
            <p id="binding-mode-live-error" data-field-error hidden class="text-sm text-red-600"></p>
        </div>

        <div data-field="binding.ids" class="flex flex-col gap-1.5" x-show="mode === @js(\App\Modules\Sites\Contracts\ChoosesItems::CHOSEN)">
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1 text-sm font-medium text-stone-800">{{ __('editor.binding.choose') }}</legend>
                <ul role="list" class="flex max-h-72 flex-col divide-y divide-stone-100 overflow-y-auto rounded-lg border border-stone-200">
                    @foreach ($choices as $choice)
                        <li>
                            <label class="flex cursor-pointer items-start gap-3 px-3 py-2.5 hover:bg-stone-50">
                                <input type="checkbox" name="binding[ids][]" value="{{ $choice->id }}" class="mt-0.5 size-4 shrink-0 rounded border-stone-300 text-brand-600 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" @checked(in_array($choice->id, $chosen, true)) @if ($loop->first) data-field-focus @endif>
                                <span class="flex min-w-0 flex-col">
                                    <span dir="auto" class="text-sm text-stone-800">{{ $choice->label }}</span>
                                    @if ($choice->detail !== null)
                                        <span dir="auto" class="text-xs text-stone-500">{{ $choice->detail }}</span>
                                    @endif
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </fieldset>
            <p id="binding-ids-live-error" data-field-error hidden class="text-sm text-red-600"></p>
        </div>

        <div data-field="binding.limit" class="flex flex-col gap-1.5">
            <label for="binding-limit" class="text-sm font-medium text-stone-800">{{ __('editor.binding.limit') }}</label>
            <input
                type="number"
                id="binding-limit"
                name="binding[limit]"
                value="{{ $limit }}"
                min="1"
                max="{{ $chooser->maxLimit() }}"
                step="1"
                inputmode="numeric"
                aria-describedby="binding-limit-hint"
                data-field-focus
                class="w-28 rounded-lg border border-stone-300 px-3 py-2 text-sm text-stone-900 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25 aria-invalid:border-red-400"
            >
            <p id="binding-limit-hint" class="text-sm text-stone-500">{{ __('editor.binding.limit_hint', ['max' => $chooser->maxLimit()]) }}</p>
            <p id="binding-limit-live-error" data-field-error hidden class="text-sm text-red-600"></p>
        </div>

        <a href="{{ route($chooser->itemsRoute()) }}" class="self-start text-sm font-medium text-brand-700 underline-offset-2 hover:underline">{{ __('editor.binding.manage', ['list' => $listName]) }}</a>
    @endif
</section>
