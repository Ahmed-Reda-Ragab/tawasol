<x-layouts::app :title="__('websites.create_title')" :breadcrumbs="[['label' => __('websites.title'), 'url' => route('websites.index')], ['label' => __('websites.create_title')]]">
    <form method="POST" action="{{ route('websites.store') }}" class="flex max-w-2xl flex-col gap-6">
        @csrf

        <x-ui.card>
            <div class="flex flex-col gap-5">
                <x-ui.input name="name" :label="__('websites.fields.name')" :hint="__('websites.hints.name')" required maxlength="120" autofocus />

                <x-ui.select
                    name="languages"
                    :label="__('websites.fields.languages')"
                    :hint="__('websites.hints.languages')"
                    :options="$languages"
                    :value="$defaultLanguages"
                    required
                />

                @if (count($presets) === 1)
                    @php($preset = array_values($presets)[0])
                    <input type="hidden" name="preset" value="{{ $preset->key }}">
                    <div class="flex flex-col gap-1.5">
                        <x-ui.label>{{ __('websites.fields.preset') }}</x-ui.label>
                        <div class="flex flex-col gap-1 rounded-lg border border-brand-200 bg-brand-50 p-4 text-sm">
                            <p class="font-semibold text-stone-900">{{ $preset->name() }}</p>
                            <p class="text-stone-600">{{ $preset->description() }}</p>
                            <p class="text-stone-500">
                                {{ __('websites.create.sections', ['list' => collect($preset->sections)->map(fn (string $type) => __('sections.types.'.$type))->join(__('websites.create.separator'))]) }}
                            </p>
                        </div>
                        <p class="text-sm text-stone-500">{{ __('websites.create.preset_intro') }}</p>
                    </div>
                @else
                    @php($chosen = old('preset', array_key_first($presets)))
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
                @endif
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-3">
            <x-ui.button variant="secondary" :href="route('websites.index')">{{ __('websites.cancel') }}</x-ui.button>
            <x-ui.button type="submit">{{ __('websites.create.submit') }}</x-ui.button>
        </div>
    </form>
</x-layouts::app>
