{{--
    The presets as radio cards (P2-11): name, short description, theme and sections. Used by
    the website create screen and the onboarding wizard. Works without JavaScript.
    $presets (array<string, Preset>), $chosen (the checked key, or null).
--}}
<fieldset class="flex flex-col gap-3" @error('preset') aria-describedby="preset-error" @enderror>
    <legend class="text-sm font-medium text-stone-800">{{ __('websites.fields.preset') }}</legend>
    <p class="-mt-1 text-sm text-stone-500">{{ __('websites.create.preset_intro') }}</p>

    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($presets as $preset)
            <label class="flex cursor-pointer flex-col gap-1.5 rounded-lg border border-stone-200 bg-white p-4 text-sm transition hover:border-brand-300 has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:ring-2 has-checked:ring-brand-500/20 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600">
                <span class="flex items-start justify-between gap-3">
                    <span class="font-semibold text-stone-900">{{ $preset->name() }}</span>
                    <input type="radio" name="preset" value="{{ $preset->key }}" @checked($chosen === $preset->key) required class="mt-0.5 size-4 shrink-0 accent-brand-600">
                </span>
                <span class="text-stone-600">{{ $preset->description() }}</span>
                <span class="text-stone-500">{{ __('websites.create.theme', ['theme' => __("themes.{$preset->template}.name")]) }}</span>
                <span class="text-stone-500">
                    {{ __('websites.create.sections', ['list' => collect($preset->sections)->map(fn (string $type) => __('sections.types.'.$type))->join(__('websites.create.separator'))]) }}
                </span>
            </label>
        @endforeach
    </div>

    <x-ui.error for="preset" />
</fieldset>
