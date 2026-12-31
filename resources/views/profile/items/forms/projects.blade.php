{{-- The fields and images of a project. Expects $item (Project), $locales, $cover and $images (thumbnails of the stored ones). --}}
@php
    $maxMegabytes = intdiv((int) config('media-library.max_file_size'), 1024 * 1024);
    $maxImages = \App\Modules\Profile\Models\Project::MAX_IMAGES;
    $projectTitle = $item->exists ? $item->listTitle() : '';
@endphp

<x-ui.card :title="__('profile.form.details')" :description="__('profile.form.details_intro', ['language' => $locales[0]->nativeName()])">
    <div class="flex flex-col gap-5">
        <x-form.locale-tabs :locales="$locales">
            @foreach ($locales as $locale)
                <x-form.locale-panel :locale="$locale">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.input
                            name="title[{{ $locale->value }}]"
                            :label="__('profile.projects.fields.title')"
                            :value="$item->getTranslationWithoutFallback('title', $locale->value)"
                            :required="$loop->first"
                            maxlength="120"
                        />
                        <x-ui.input
                            name="role[{{ $locale->value }}]"
                            :label="__('profile.projects.fields.role')"
                            :value="$item->getTranslationWithoutFallback('role', $locale->value)"
                            maxlength="120"
                        />
                    </div>
                    <x-ui.input
                        name="category[{{ $locale->value }}]"
                        :label="__('profile.projects.fields.category')"
                        :value="$item->getTranslationWithoutFallback('category', $locale->value)"
                        :hint="__('profile.projects.hints.category')"
                        maxlength="40"
                    />
                    <x-ui.textarea
                        name="summary[{{ $locale->value }}]"
                        :label="__('profile.projects.fields.summary')"
                        :value="$item->getTranslationWithoutFallback('summary', $locale->value)"
                        :hint="__('profile.projects.hints.summary')"
                        rows="3"
                        maxlength="500"
                    />
                </x-form.locale-panel>
            @endforeach
        </x-form.locale-tabs>

        <div class="grid gap-5 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <x-ui.input name="link" type="url" :label="__('profile.projects.fields.link')" :value="$item->link" :hint="__('profile.projects.hints.link')" maxlength="255" />
            </div>
            <x-ui.input name="year" type="number" inputmode="numeric" dir="ltr" :label="__('profile.projects.fields.year')" :value="$item->year" min="1950" :max="now()->year + 10" />
        </div>

        <div>
            <input type="hidden" name="is_featured" value="0">
            <x-ui.checkbox name="is_featured" :label="__('profile.projects.fields.is_featured')" :hint="__('profile.projects.hints.is_featured')" :checked="$item->is_featured" />
        </div>
    </div>
</x-ui.card>

<x-ui.card :title="__('profile.projects.case_study_title')" :description="__('profile.projects.case_study_intro')">
    <x-form.locale-tabs :locales="$locales">
        @foreach ($locales as $locale)
            <x-form.locale-panel :locale="$locale">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input
                        name="client_industry[{{ $locale->value }}]"
                        :label="__('profile.projects.fields.client_industry')"
                        :value="$item->getTranslationWithoutFallback('client_industry', $locale->value)"
                        :hint="__('profile.projects.hints.client_industry')"
                        maxlength="80"
                    />
                    <x-ui.input
                        name="tools[{{ $locale->value }}]"
                        :label="__('profile.projects.fields.tools')"
                        :value="$item->getTranslationWithoutFallback('tools', $locale->value)"
                        :hint="__('profile.projects.hints.tools')"
                        maxlength="200"
                    />
                </div>
                @foreach (['problem', 'solution', 'result'] as $part)
                    <x-ui.textarea
                        name="{{ $part }}[{{ $locale->value }}]"
                        :label="__('profile.projects.fields.'.$part)"
                        :value="$item->getTranslationWithoutFallback($part, $locale->value)"
                        :hint="__('profile.projects.hints.'.$part)"
                        rows="3"
                        maxlength="1000"
                    />
                @endforeach
            </x-form.locale-panel>
        @endforeach
    </x-form.locale-tabs>
</x-ui.card>

<x-ui.card :title="__('profile.projects.images_title')" :description="__('profile.projects.images_intro')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3">
            @if ($cover !== null)
                <p class="text-sm font-medium text-stone-800">{{ __('profile.projects.current_cover') }}</p>
                <img src="{{ $cover['url'] }}" alt="{{ __('profile.projects.cover_alt', ['title' => $projectTitle]) }}" class="aspect-[4/3] w-48 rounded-lg object-cover ring-1 ring-stone-200">
                <div>
                    <input type="hidden" name="remove_cover" value="0">
                    <x-ui.checkbox name="remove_cover" :label="__('profile.projects.fields.remove_cover')" />
                </div>
            @endif

            <x-ui.file name="cover" :label="__('profile.projects.fields.cover')" :hint="__('profile.projects.hints.cover', ['max' => $maxMegabytes])" accept="image/jpeg,image/png,image/webp" />
        </div>

        <div class="flex flex-col gap-3">
            @if ($images !== [])
                <p class="text-sm font-medium text-stone-800">{{ __('profile.projects.current_images') }}</p>
                <ul role="list" class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach ($images as $image)
                        <li class="flex flex-col gap-2">
                            <img src="{{ $image['url'] }}" alt="{{ __('profile.projects.image_alt', ['position' => $loop->iteration, 'title' => $projectTitle]) }}" class="aspect-[4/3] w-full rounded-lg object-cover ring-1 ring-stone-200">
                            <div class="flex items-start gap-3">
                                <input
                                    type="checkbox"
                                    name="remove_images[]"
                                    id="remove-image-{{ $loop->iteration }}"
                                    value="{{ $image['uuid'] }}"
                                    @checked(in_array($image['uuid'], (array) old('remove_images', []), true))
                                    class="mt-0.5 size-4 shrink-0 rounded border-stone-300 text-brand-600 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                <label for="remove-image-{{ $loop->iteration }}" class="text-sm text-stone-800">{{ __('profile.projects.remove_image', ['position' => $loop->iteration]) }}</label>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-ui.file name="images[]" :label="__('profile.projects.fields.images')" :hint="__('profile.projects.hints.images', ['max' => $maxImages])" accept="image/jpeg,image/png,image/webp" multiple />
            <x-ui.error for="images.*" id="images-each-error" />
        </div>
    </div>
</x-ui.card>
