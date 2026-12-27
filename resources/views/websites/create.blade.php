<x-layouts::app :title="__('websites.create_title')" :breadcrumbs="[['label' => __('websites.title'), 'url' => route('websites.index')], ['label' => __('websites.create_title')]]">
    <form method="POST" action="{{ route('websites.store') }}" class="flex max-w-2xl flex-col gap-6">
        @csrf

        <x-ui.card>
            <div class="flex flex-col gap-5 p-5">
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
                    <x-ui.select
                        name="preset"
                        :label="__('websites.fields.preset')"
                        :hint="__('websites.create.preset_intro')"
                        :options="collect($presets)->map(fn ($preset) => $preset->name())->all()"
                        required
                    />
                @endif
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-3">
            <x-ui.button variant="secondary" :href="route('websites.index')">{{ __('websites.cancel') }}</x-ui.button>
            <x-ui.button type="submit">{{ __('websites.create.submit') }}</x-ui.button>
        </div>
    </form>
</x-layouts::app>
