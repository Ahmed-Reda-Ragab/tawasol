{{--
    The add-section picker: step 1 the type (grouped by category), step 2 one of its
    layouts as wireframe cards, and where the section goes. Posts to
    websites.sections.store; the new section opens in the editor.
    State: sectionEditor.picker (openPicker, choosePickerType, pickerBack).
--}}
@php
    $afterOptions =['' => __('editor.picker.at_end')] + $sections->mapWithKeys(fn ($section, int $index): array => [
        $section->id => __('editor.picker.after', ['section' => ($index + 1).'. '.$labels->sectionName($section, $contentLocale)]),
    ])->all();
@endphp

<x-ui.modal name="add-section" :title="__('editor.picker.title')" max-width="xl">
    <form id="add-section-form" method="POST" action="{{ route('websites.sections.store', $website) }}" class="flex flex-col gap-5">
        @csrf
        <input type="hidden" name="type" x-bind:value="picker.type ?? ''">

        <div x-show="picker.step === 'type'" class="flex flex-col gap-5">
            <p class="text-sm text-stone-600">{{ __('editor.picker.choose_type') }}</p>

            @foreach ($catalog as $categoryKey => $group)
                <section class="flex flex-col gap-2" aria-labelledby="picker-category-{{ $categoryKey }}">
                    <h3 id="picker-category-{{ $categoryKey }}" class="text-xs font-semibold tracking-wide text-stone-500 uppercase">{{ $labels->categoryName($group['category']) }}</h3>

                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach ($group['types'] as $type)
                            @php($description = $labels->typeDescription($type->key()))
                            <li>
                                <button
                                    type="button"
                                    data-picker-type="{{ $type->key() }}"
                                    x-on:click="choosePickerType(@js($type->key()), @js($type->variants()[0]))"
                                    class="flex h-full w-full flex-col items-start gap-1 rounded-lg border border-stone-200 p-3 text-start hover:border-brand-500 hover:bg-brand-50/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                    <span class="text-sm font-medium text-stone-900">{{ $labels->typeName($type->key()) }}</span>
                                    @if ($description !== null)
                                        <span class="text-sm text-stone-500">{{ $description }}</span>
                                    @endif
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <div x-cloak x-show="picker.step === 'variant'" class="flex flex-col gap-5">
            <div>
                <button type="button" x-on:click="pickerBack()" class="inline-flex items-center gap-1 rounded-md text-sm font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600">
                    <x-ui.icon name="chevron-start" class="size-4" />
                    {{ __('editor.picker.back') }}
                </button>
            </div>

            @foreach ($catalog as $group)
                @foreach ($group['types'] as $type)
                    <fieldset
                        data-picker-variants
                        x-show="picker.type === @js($type->key())"
                        x-bind:disabled="picker.type !== @js($type->key())"
                        disabled
                        class="flex flex-col gap-3"
                    >
                        <legend class="mb-3 text-sm font-medium text-stone-800">{{ __('editor.picker.choose_variant', ['type' => $labels->typeName($type->key())]) }}</legend>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($type->variants() as $variant)
                                <label class="flex cursor-pointer flex-col gap-2 rounded-lg border border-stone-200 p-2 hover:border-stone-300 has-checked:border-brand-500 has-checked:ring-2 has-checked:ring-brand-500/20 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600">
                                    <input type="radio" name="variant" value="{{ $variant }}" x-model="picker.variant" class="sr-only">
                                    @include('websites.editor.wireframe', ['variant' => $variant, 'typeKey' => $type->key()])
                                    <span class="text-sm font-medium text-stone-800">{{ $labels->variantName($variant, $type->key()) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            @endforeach

            @if ($sections->isNotEmpty())
                <x-ui.select name="after" :label="__('editor.picker.position')" :options="$afterOptions" :value="$selected?->id" />
            @endif
        </div>
    </form>

    <x-slot:footer>
        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'add-section')">{{ __('editor.picker.cancel') }}</x-ui.button>
        <x-ui.button type="submit" form="add-section-form" icon="plus" x-bind:disabled="picker.step !== 'variant'">{{ __('editor.picker.submit') }}</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
