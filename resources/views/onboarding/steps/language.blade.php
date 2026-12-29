{{--
    Step 1: the website languages, one or both, the one it opens in first.
    $languages (list<SiteLanguages>), $chosen (a SiteLanguages value).
--}}
@php($current = old('languages', $chosen))

<fieldset class="flex flex-col gap-3" @error('languages') aria-describedby="languages-error" @enderror>
    <legend class="sr-only">{{ __('websites.fields.languages') }}</legend>

    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($languages as $choice)
            <label class="flex cursor-pointer flex-col gap-1.5 rounded-lg border border-stone-200 bg-white p-4 text-sm transition hover:border-brand-300 has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:ring-2 has-checked:ring-brand-500/20 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600">
                <span class="flex items-start justify-between gap-3">
                    <span class="font-semibold text-stone-900">{{ $choice->label() }}</span>
                    <input type="radio" name="languages" value="{{ $choice->value }}" @checked($current === $choice->value) required class="mt-0.5 size-4 shrink-0 accent-brand-600">
                </span>
                <span class="text-stone-600">{{ __('onboarding.languages.'.$choice->value) }}</span>
            </label>
        @endforeach
    </div>

    <x-ui.error for="languages" />
</fieldset>
