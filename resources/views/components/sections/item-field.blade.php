{{--
    One part of a list item, inside the x-for of <x-sections.repeater>: the same controls as
    <x-sections.field>, with names and ids built by repeaterField from the item's position.
    Every field type that a list may hold has a case here.

    <x-sections.item-field :field="$sub" :first="'ar'" />                       a shared part, posted in the first language
    <x-sections.item-field :field="$sub" :language="$locale" :first="'ar'" />   a translated part, in that language

    Reads `item` and `index` from the x-for.
--}}
@props([
    'field',
    'first',
    'language' => null,
    'showLanguage' => false,
    'media' => false,
    'gallery' => false,
])

@php
    $code = $language?->value ?? $first;
    $translated = $language !== null;
    $args = \Illuminate\Support\Js::from($code).', index, '.\Illuminate\Support\Js::from($field->key);
    $model = $translated
        ? 'item.translated['.\Illuminate\Support\Js::from($code).']['.\Illuminate\Support\Js::from($field->key).']'
        : 'item.shared['.\Illuminate\Support\Js::from($field->key).']';
    $label = __($field->label);
    $hint = $field->hint ? __($field->hint) : null;
    $input = 'block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 shadow-xs placeholder:text-stone-400 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25 aria-invalid:border-red-400';
    $languageAttributes = $translated ? 'lang="'.$code.'" dir="'.$language->direction().'"' : '';
    $option = 'flex aspect-square cursor-pointer items-center justify-center rounded-md border border-stone-200 bg-white text-stone-600 hover:border-stone-300 has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:text-brand-700 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600';
@endphp

<div x-bind:data-field="fieldKey({{ $args }})" @if ($translated) data-locale="{{ $code }}" @endif class="flex flex-col gap-1.5">
    @if (in_array($field->type(), ['text', 'textarea', 'rich_text', 'number', 'url', 'select', 'condition'], true))
        <label x-bind:for="inputId({{ $args }})" class="text-sm font-medium text-stone-800">
            <span class="inline-block first-letter:uppercase">{{ $label }}</span>
            @if ($translated && $showLanguage)
                <span class="text-xs font-normal text-stone-500">({{ $language->nativeName() }})</span>
            @endif
            @if ($field->required)
                <span class="text-red-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @switch($field->type())
        @case('text')
            <input
                type="text"
                x-bind:id="inputId({{ $args }})"
                x-bind:name="name({{ $args }})"
                x-model="{{ $model }}"
                maxlength="{{ $field->maxLength }}"
                @if ($translated) {!! $languageAttributes !!} x-bind:data-translation="translationKey(item, @js($field->key))" @if ($field->required) data-translation-required="true" @endif @endif
                @if ($field->required) aria-required="true" @endif
                class="{{ $input }}"
            >
            @break

        @case('textarea')
        @case('rich_text')
            <textarea
                rows="3"
                x-bind:id="inputId({{ $args }})"
                x-bind:name="name({{ $args }})"
                x-model="{{ $model }}"
                maxlength="{{ $field->maxLength }}"
                @if ($translated) {!! $languageAttributes !!} x-bind:data-translation="translationKey(item, @js($field->key))" @if ($field->required) data-translation-required="true" @endif @endif
                @if ($field->required) aria-required="true" @endif
                class="{{ $input }}"
            ></textarea>
            @break

        @case('number')
            <input
                type="number"
                dir="ltr"
                inputmode="{{ $field->decimals > 0 ? 'decimal' : 'numeric' }}"
                x-bind:id="inputId({{ $args }})"
                x-bind:name="name({{ $args }})"
                x-model="{{ $model }}"
                @if ($field->min !== null) min="{{ $field->min }}" @endif
                @if ($field->max !== null) max="{{ $field->max }}" @endif
                step="{{ $field->step ?? ($field->decimals > 0 ? 1 / (10 ** $field->decimals) : 1) }}"
                @if ($field->required) aria-required="true" @endif
                class="{{ $input }} max-w-48"
            >
            @break

        @case('url')
            <input
                type="text"
                dir="ltr"
                inputmode="url"
                autocomplete="off"
                spellcheck="false"
                x-bind:id="inputId({{ $args }})"
                x-bind:name="name({{ $args }})"
                x-model="{{ $model }}"
                maxlength="{{ \App\Modules\Sites\DTOs\Fields\UrlField::MAX_LENGTH }}"
                @if ($field->required) aria-required="true" @endif
                class="{{ $input }}"
            >
            <p class="text-sm text-amber-700" aria-live="polite"><span x-show="! urlAllowed({{ $model }})">{{ __('editor.url.invalid') }}</span></p>
            @break

        @case('select')
            @php
                $lockedOptions = array_filter($field->features, static fn (string $feature): bool => ! app(\App\Modules\Sites\Services\PaidQuestions::class)->unlocked($feature));
            @endphp
            <select x-bind:id="inputId({{ $args }})" x-bind:name="name({{ $args }})" x-model="{{ $model }}" class="{{ $input }}">
                @foreach ($field->options as $optionValue => $optionLabel)
                    @if (isset($lockedOptions[$optionValue]))
                        <option value="{{ $optionValue }}" x-bind:disabled="{{ $model }} !== @js($optionValue)">{{ __('editor.questions.paid_type', ['type' => __($optionLabel)]) }}</option>
                    @else
                        <option value="{{ $optionValue }}">{{ __($optionLabel) }}</option>
                    @endif
                @endforeach
            </select>
            @break

        @case('condition')
            @php
                $locked = ! app(\App\Modules\Sites\Services\PaidQuestions::class)->unlocked(\App\Modules\Sites\Services\PaidQuestions::CONDITIONS);
                $yesNo = \Illuminate\Support\Js::from(['yes' => __('forms.yes', [], $first), 'no' => __('forms.no', [], $first)]);
            @endphp
            <select x-bind:id="inputId({{ $args }})" x-bind:name="name({{ $args }})" x-on:change="{{ $model }} = $event.target.value" class="{{ $input }}">
                <option value="">{{ __('editor.questions.always') }}</option>
                <template x-for="answer in conditionAnswers(index, {{ $yesNo }}, @js(__('editor.questions.after')), {{ $locked ? 'true' : 'false' }})" x-bind:key="answer.value">
                    <option x-bind:value="answer.value" x-text="answer.label" x-bind:selected="{{ $model }} === answer.value"></option>
                </template>
            </select>
            <p class="text-sm text-stone-500">
                @if ($locked)
                    {{ __('editor.questions.condition_upgrade') }}
                    <a href="{{ route('billing.index') }}" class="font-medium text-brand-700 hover:underline">{{ __('billing.upgrade.action') }}</a>
                @else
                    {{ __('editor.questions.condition_hint') }}
                @endif
            </p>
            @break

        @case('toggle')
            <div class="flex items-start gap-3">
                <input type="hidden" x-bind:name="name({{ $args }})" x-bind:value="{{ $model }} ? 1 : 0">
                <input type="checkbox" x-bind:id="inputId({{ $args }})" x-model="{{ $model }}" class="mt-0.5 size-4 shrink-0 rounded border-stone-300 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                <label x-bind:for="inputId({{ $args }})" class="text-sm text-stone-800 first-letter:uppercase">{{ $label }}</label>
            </div>
            @break

        @case('icon')
            <fieldset class="flex flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-medium text-stone-800 first-letter:uppercase">{{ $label }}</legend>
                <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-8">
                    @unless ($field->required)
                        <label class="{{ $option }}" title="{{ __('editor.icons.none') }}">
                            <input type="radio" value="" x-bind:name="name({{ $args }})" x-model="{{ $model }}" class="sr-only" data-field-focus>
                            <x-ui.icon name="x" class="size-4 text-stone-400" />
                            <span class="sr-only">{{ __('editor.icons.none') }}</span>
                        </label>
                    @endunless
                    @foreach ($field->icons() as $icon)
                        @php
                            $iconLabel = \Illuminate\Support\Facades\Lang::has('editor.icons.'.$icon) ? __('editor.icons.'.$icon) : \Illuminate\Support\Str::headline($icon);
                        @endphp
                        <label class="{{ $option }}" title="{{ $iconLabel }}">
                            <input type="radio" value="{{ $icon }}" x-bind:name="name({{ $args }})" x-model="{{ $model }}" class="sr-only" @if ($field->required && $loop->first) data-field-focus @endif>
                            <x-ui.icon :name="$icon" class="size-5" />
                            <span class="sr-only">{{ $iconLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            @break

        @case('image')
            <span class="text-sm font-medium text-stone-800 first-letter:uppercase" x-bind:id="inputId({{ $args }}) + '-label'">
                {{ $label }}
                @if ($field->required)
                    <span class="text-red-600" aria-hidden="true">*</span>
                @endif
            </span>
            <input type="hidden" x-bind:name="name({{ $args }})" x-bind:value="{{ $model }} ?? ''">
            <div role="group" x-bind:aria-labelledby="inputId({{ $args }}) + '-label'" @class(['flex gap-3', 'flex-col' => $gallery, 'items-center' => ! $gallery])>
                <div @class([
                    'relative flex shrink-0 items-center justify-center overflow-hidden rounded-md bg-stone-100',
                    'aspect-[4/3] w-full' => $gallery,
                    'size-20' => ! $gallery,
                ])>
                    <img x-show="item.thumbs[@js($field->key)]" x-bind:src="item.thumbs[@js($field->key)]" x-bind:alt="itemImageAlt(item)" class="size-full object-cover">
                    <x-ui.icon name="photo" class="size-8 text-stone-400" x-show="! item.thumbs[{{ \Illuminate\Support\Js::from($field->key) }}]" />
                    <div x-show="item.busy[@js($field->key)]" class="absolute inset-x-2 bottom-2 h-1.5 overflow-hidden rounded-full bg-white/80">
                        <div class="h-full rounded-full bg-brand-500 transition-[width]" x-bind:style="`width: ${item.progress[@js($field->key)] ?? 0}%`"></div>
                    </div>
                </div>

                @if ($media)
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button size="sm" variant="secondary" icon="arrow-up-tray" data-field-focus x-on:click="chooseItemFile(item, {{ \Illuminate\Support\Js::from($field->key) }})" x-bind:disabled="Boolean(item.busy[{{ \Illuminate\Support\Js::from($field->key) }}])">
                            <span x-text="{{ $model }} ? @js(__('editor.image.replace')) : @js(__('editor.image.upload'))"></span>
                        </x-ui.button>
                        <x-ui.button size="sm" variant="secondary" icon="photo" x-on:click="openLibrary({ item: item.id, field: {{ \Illuminate\Support\Js::from($field->key) }} })">{{ __('editor.image.library') }}</x-ui.button>
                        @unless ($field->required)
                            <x-ui.button size="sm" variant="ghost" icon="trash" x-show="{{ $model }}" x-on:click="clearItemImage(item, {{ \Illuminate\Support\Js::from($field->key) }})">{{ __('editor.image.remove') }}</x-ui.button>
                        @endunless
                    </div>
                @endif
            </div>
            <p x-show="item.errors[@js($field->key)]" x-text="item.errors[@js($field->key)]" class="text-sm text-red-600"></p>
            @break

        @default
            @php
                throw new InvalidArgumentException('No editor control for the list field type ['.$field->type().'].');
            @endphp
    @endswitch

    @if ($hint)
        <p class="text-sm text-stone-500">{{ $hint }}</p>
    @endif

    <p data-field-error hidden x-bind:id="inputId({{ $args }}) + '-live-error'" class="text-sm text-red-600"></p>
</div>
