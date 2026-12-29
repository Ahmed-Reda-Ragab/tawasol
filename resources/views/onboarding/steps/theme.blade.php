{{--
    Step 4: the theme, from the theme registry, each with a small sketch in its colours and
    its swatches. The preset's own theme is marked as suggested, a premium one as premium
    (choosing it needs a plan with templates.premium, P4-04).
    $themes (array<string, Theme>), $chosen and $suggested (theme keys).
--}}
@php($current = old('theme', $chosen))

<fieldset class="flex flex-col gap-3" @error('theme') aria-describedby="theme-error" @enderror>
    <legend class="sr-only">{{ __('websites.show.theme') }}</legend>

    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($themes as $theme)
            @php($colors = $theme->colors)
            <label class="flex cursor-pointer flex-col gap-3 rounded-lg border border-stone-200 bg-white p-4 text-sm transition hover:border-brand-300 has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:ring-2 has-checked:ring-brand-500/20 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600">
                <span class="flex items-start justify-between gap-3">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-stone-900">{{ $theme->name() }}</span>
                        @if ($theme->key === $suggested)
                            <x-ui.badge color="brand">{{ __('onboarding.theme.suggested') }}</x-ui.badge>
                        @endif
                        @if ($theme->premium)
                            <x-ui.badge color="amber">{{ __('websites.themes_page.premium') }}</x-ui.badge>
                        @endif
                    </span>
                    <input type="radio" name="theme" value="{{ $theme->key }}" @checked($current === $theme->key) required class="mt-0.5 size-4 shrink-0 accent-brand-600">
                </span>

                <span aria-hidden="true" class="flex h-20 overflow-hidden rounded-md border border-stone-200" style="background-color: {{ $colors['bg'] }}">
                    <span class="flex flex-1 flex-col justify-center gap-1.5 px-3">
                        <span class="h-2 w-2/3 rounded-full" style="background-color: {{ $colors['ink'] }}"></span>
                        <span class="h-1.5 w-1/2 rounded-full" style="background-color: {{ $colors['muted'] }}"></span>
                        <span class="mt-1 h-3.5 w-14 rounded" style="background-color: {{ $colors['primary'] }}"></span>
                    </span>
                    <span class="flex w-1/3 items-center justify-center" style="background-color: {{ $colors['surface'] }}">
                        <span class="size-6 rounded-full" style="background-color: {{ $colors['accent'] }}"></span>
                    </span>
                </span>

                <span class="flex gap-1.5" role="img" aria-label="{{ __('onboarding.theme.colors', ['theme' => $theme->name()]) }}">
                    @foreach (['primary', 'accent', 'surface', 'ink'] as $token)
                        <span class="size-5 rounded-full border border-stone-200" style="background-color: {{ $colors[$token] }}"></span>
                    @endforeach
                </span>

                <span class="text-stone-600">{{ $theme->description() }}</span>
            </label>
        @endforeach
    </div>

    <x-ui.error for="theme" />
</fieldset>
