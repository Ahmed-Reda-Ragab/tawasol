{{--
    The Look tab of the section form (P1-31): the layout as wireframe cards, the background
    tone as swatches in the website's theme colours, and the menu choice. All are radio
    buttons or a checkbox, so arrow keys and Space work as usual.
    Needs $selected, $selectedType, $labels, $menu, $tone (SectionTone) and $swatches (tone => colours).
--}}
@php
    $card = 'flex cursor-pointer flex-col gap-2 rounded-lg border border-stone-200 bg-white p-2 hover:border-stone-300 has-checked:border-brand-500 has-checked:ring-2 has-checked:ring-brand-500/20 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600';
@endphp

<div class="@container flex flex-col gap-6">
    <div data-field="variant" class="flex flex-col gap-1.5">
        <fieldset class="flex flex-col gap-3">
            <legend class="mb-3 text-sm font-semibold text-stone-900">{{ __('editor.look.variant') }}</legend>

            <div class="grid grid-cols-2 gap-3 @md:grid-cols-3">
                @foreach ($selectedType->variants() as $variant)
                    <label class="{{ $card }}">
                        <input type="radio" name="variant" value="{{ $variant }}" class="sr-only" @checked($selected->variant === $variant) @if ($loop->first) data-field-focus @endif>
                        @include('websites.editor.wireframe', ['variant' => $variant, 'typeKey' => $selectedType->key()])
                        <span class="text-sm font-medium text-stone-800">{{ $labels->variantName($variant, $selectedType->key()) }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <p id="variant-live-error" data-field-error hidden class="text-sm text-red-600"></p>
    </div>

    <div data-field="settings.tone" class="flex flex-col gap-1.5">
        <fieldset class="flex flex-col gap-3" aria-describedby="tone-hint">
            <legend class="mb-1 text-sm font-semibold text-stone-900">{{ __('editor.look.tone') }}</legend>
            <p id="tone-hint" class="text-sm text-stone-500">{{ __('editor.look.tone_hint') }}</p>

            <div class="grid grid-cols-2 gap-3 @lg:grid-cols-4">
                @foreach (\App\Modules\Sites\Enums\SectionTone::cases() as $toneCase)
                    @php($swatch = $swatches[$toneCase->value])
                    <label class="{{ $card }}" data-tone-swatch="{{ $toneCase->value }}">
                        <input type="radio" name="settings[tone]" value="{{ $toneCase->value }}" class="sr-only" @checked($tone === $toneCase) @if ($loop->first) data-field-focus @endif>
                        <span
                            class="flex aspect-[5/3] w-full flex-col justify-center gap-1.5 rounded-md px-3 ring-1 ring-stone-200 ring-inset"
                            style="background-color: {{ $swatch['background'] }}; color: {{ $swatch['text'] }};"
                            aria-hidden="true"
                        >
                            <span class="text-base leading-none font-semibold">{{ __('editor.look.sample') }}</span>
                            <span class="h-1 w-8 rounded-full" style="background-color: {{ $swatch['accent'] }};"></span>
                        </span>
                        <span class="text-sm font-medium text-stone-800">{{ __('editor.tones.'.$toneCase->value) }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <p id="tone-live-error" data-field-error hidden class="text-sm text-red-600"></p>
    </div>

    <div data-field="settings.in_menu" class="flex flex-col gap-3 border-t border-stone-200 pt-5">
        <h3 class="text-sm font-semibold text-stone-900">{{ __('editor.look.menu') }}</h3>
        <input type="hidden" name="settings[in_menu]" value="0">
        <x-ui.checkbox name="settings[in_menu]" :label="__('editor.fields.in_menu')" :hint="__('editor.hints.in_menu')" :checked="$menu->includes($selected)" data-field-focus />
        <p id="in-menu-live-error" data-field-error hidden class="text-sm text-red-600"></p>
    </div>
</div>
