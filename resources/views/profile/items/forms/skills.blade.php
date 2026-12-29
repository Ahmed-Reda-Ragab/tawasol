{{-- The fields of a skill. Expects $item (Skill) and $locales. --}}
<x-ui.card :title="__('profile.form.details')" :description="__('profile.form.details_intro', ['language' => $locales[0]->nativeName()])">
    <div class="flex flex-col gap-5">
        <x-form.locale-tabs :locales="$locales">
            @foreach ($locales as $locale)
                <x-form.locale-panel :locale="$locale">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.input
                            name="name[{{ $locale->value }}]"
                            :label="__('profile.skills.fields.name')"
                            :value="$item->getTranslationWithoutFallback('name', $locale->value)"
                            :hint="__('profile.skills.hints.name')"
                            :required="$loop->first"
                            maxlength="60"
                        />
                        <x-ui.input
                            name="group[{{ $locale->value }}]"
                            :label="__('profile.skills.fields.group')"
                            :value="$item->getTranslationWithoutFallback('group', $locale->value)"
                            :hint="__('profile.skills.hints.group')"
                            maxlength="60"
                        />
                    </div>
                </x-form.locale-panel>
            @endforeach
        </x-form.locale-tabs>

        <div class="sm:max-w-xs">
            <x-ui.select
                name="level"
                :label="__('profile.skills.fields.level')"
                :options="collect(range(1, \App\Modules\Profile\Models\Skill::MAX_LEVEL))->mapWithKeys(fn (int $level): array => [$level => __('profile.skills.level_of', ['level' => $level, 'max' => \App\Modules\Profile\Models\Skill::MAX_LEVEL])])->all()"
                :value="$item->level"
                :placeholder="__('profile.skills.no_level')"
                :hint="__('profile.skills.hints.level')"
            />
        </div>
    </div>
</x-ui.card>
