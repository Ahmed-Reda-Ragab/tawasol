{{-- Items of a repeater field, added and removed with Alpine. Included by <x-sections.field>. --}}
@php
    $fieldClasses = 'block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 shadow-xs focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25';
    $blank = collect($field->fields)->mapWithKeys(fn ($sub): array => [$sub->key => $sub->type() === 'toggle' ? false : ''])->all();
    $base = (new \App\Support\Forms\FieldName($name))->key();
    $itemErrors = collect(($errors ?? new \Illuminate\Support\ViewErrorBag)->getMessages())
        ->filter(fn (array $messages, string $key): bool => str_starts_with($key, $base.'.'))
        ->map(fn (array $messages): string => $messages[0])
        ->all();
@endphp

<fieldset
    x-data="{ items: @js($items), blank: @js($blank), max: {{ $field->maxItems }}, errors: @js($itemErrors) }"
    class="flex flex-col gap-3"
>
    <legend class="mb-1.5 text-sm font-medium text-stone-800 first-letter:uppercase">{{ __($field->label) }}</legend>

    <template x-for="(item, index) in items" :key="index">
        <div class="flex flex-col gap-3 rounded-lg border border-stone-200 p-4">
            @foreach ($field->fields as $sub)
                <label class="flex flex-col gap-1.5 text-sm font-medium text-stone-800">
                    <span class="first-letter:uppercase">{{ __($sub->label) }}</span>
                    @if ($sub->type() === 'textarea')
                        <textarea rows="3" class="{{ $fieldClasses }}" :name="`{{ $name }}[${index}][{{ $sub->key }}]`" x-model="item['{{ $sub->key }}']"></textarea>
                    @elseif ($sub->type() === 'select')
                        <select class="{{ $fieldClasses }}" :name="`{{ $name }}[${index}][{{ $sub->key }}]`" x-model="item['{{ $sub->key }}']">
                            @foreach ($sub->options as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}">{{ __($optionLabel) }}</option>
                            @endforeach
                        </select>
                    @elseif ($sub->type() === 'toggle')
                        <input type="hidden" :name="`{{ $name }}[${index}][{{ $sub->key }}]`" :value="item['{{ $sub->key }}'] ? 1 : 0">
                        <input type="checkbox" class="size-4 rounded border-stone-300 text-brand-600" x-model="item['{{ $sub->key }}']">
                    @else
                        <input type="text" class="{{ $fieldClasses }}" :name="`{{ $name }}[${index}][{{ $sub->key }}]`" x-model="item['{{ $sub->key }}']">
                    @endif
                    <span class="text-sm font-normal text-red-600" x-show="errors[`{{ $base }}.${index}.{{ $sub->key }}`]" x-text="errors[`{{ $base }}.${index}.{{ $sub->key }}`]"></span>
                </label>
            @endforeach
            <div>
                <x-ui.button type="button" variant="ghost" size="sm" x-on:click="items.splice(index, 1); errors = {}">{{ __('sections.remove_item') }}</x-ui.button>
            </div>
        </div>
    </template>

    <div>
        <x-ui.button type="button" variant="secondary" size="sm" icon="plus" x-on:click="items.length < max && items.push({ ...blank })" x-bind:disabled="items.length >= max">
            {{ __('sections.add_item') }}
        </x-ui.button>
    </div>
</fieldset>
