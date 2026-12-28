{{--
    The website's image library in a modal (P1-26, P1-28), shared by every image widget of
    a form. Alpine: imageLibrary (resources/js/editor/fields/library.js).

    <x-sections.image-library :media="$media" />   once per form; $media as built by <x-sections.form>

    A widget opens it with the window event open-image-library { target, context, multiple }
    and gets image-library-picked { target, context, images } back. Deleting an image sends
    image-library-deleted { uuid }; an image still shown on the website is refused (409) and
    the sections that show it are listed.
    Every button is type="button": the modal sits inside the section form.
--}}
@props([
    'media',
])

@php
    $config = [
        'index' => $media['index'],
        'destroy' => $media['destroy'],
        'token' => $media['token'],
        'typeNames' => collect(app(\App\Modules\Sites\Services\SectionRegistry::class)->all())
            ->map(static fn ($type, string $key): string => __('sections.types.'.$key))
            ->all(),
        'messages' => [
            'choose' => __('editor.library.choose'),
            'delete' => __('editor.library.delete'),
            'deleted' => __('editor.library.deleted'),
            'deleteFailed' => __('editor.library.delete_failed'),
            'chosenCount' => __('editor.library.chosen_count'),
        ],
    ];
    $smallButton = 'inline-flex items-center justify-center rounded-md px-2 py-1 text-xs font-medium focus-visible:outline-2 focus-visible:outline-offset-2';
@endphp

<x-ui.modal name="image-library" :title="__('editor.library.title')" max-width="xl">
    <div x-data="imageLibrary(@js($config))" x-on:open-image-library.window="open($event.detail)" data-image-library class="flex flex-col gap-4">
        <p class="text-sm text-stone-600" x-text="multiple ? @js(__('editor.library.intro_multiple')) : @js(__('editor.library.intro'))">{{ __('editor.library.intro') }}</p>
        <p class="sr-only" aria-live="polite" x-text="announcement"></p>

        <p x-show="loading" class="text-sm text-stone-500">{{ __('editor.library.loading') }}</p>

        <div x-cloak x-show="failed" role="alert" class="flex flex-wrap items-center gap-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">
            <span>{{ __('editor.library.load_failed') }}</span>
            <x-ui.button size="sm" variant="secondary" x-on:click="load()">{{ __('editor.library.retry') }}</x-ui.button>
        </div>

        <p x-cloak x-show="! loading && ! failed && images.length === 0" class="text-sm text-stone-500">{{ __('editor.library.empty') }}</p>

        <ul x-cloak x-show="images.length > 0" class="grid max-h-[60dvh] grid-cols-2 gap-3 overflow-y-auto p-0.5 sm:grid-cols-4">
            <template x-for="image in images" :key="image.uuid">
                <li
                    class="flex min-w-0 flex-col gap-1.5 rounded-lg border p-1.5"
                    x-bind:class="isChosen(image) ? 'border-brand-500 ring-2 ring-brand-500/20' : 'border-stone-200'"
                >
                    <button
                        type="button"
                        x-on:click="choose(image)"
                        x-bind:aria-label="chooseLabel(image)"
                        x-bind:aria-pressed="multiple ? isChosen(image).toString() : null"
                        class="relative flex aspect-square items-center justify-center overflow-hidden rounded-md bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <img x-show="image.thumb_url" x-bind:src="image.thumb_url" alt="" loading="lazy" class="size-full object-cover">
                        <x-ui.icon name="photo" class="size-8 text-stone-400" x-show="! image.thumb_url" />
                        <span x-show="isChosen(image)" class="absolute end-1.5 top-1.5 rounded-full bg-white text-brand-600">
                            <x-ui.icon name="check-circle" class="size-6" />
                        </span>
                    </button>

                    <div class="flex items-center gap-1">
                        <span class="min-w-0 flex-1 truncate text-xs text-stone-600" dir="auto" x-text="image.name"></span>
                        <button
                            type="button"
                            x-on:click="askDelete(image)"
                            x-bind:aria-label="deleteLabel(image)"
                            x-bind:title="deleteLabel(image)"
                            class="inline-flex size-7 shrink-0 items-center justify-center rounded-md text-stone-500 hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-brand-600"
                        >
                            <x-ui.icon name="trash" class="size-4" />
                        </button>
                    </div>

                    <div x-show="confirming === image.uuid" class="flex flex-col gap-1.5 rounded-md bg-red-50 p-2 text-xs text-red-800">
                        <p>{{ __('editor.library.confirm_delete') }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" data-confirm-delete x-on:click="destroy(image)" class="{{ $smallButton }} bg-red-600 text-white hover:bg-red-700 focus-visible:outline-red-600">{{ __('editor.library.confirm_yes') }}</button>
                            <button type="button" x-on:click="confirming = null" class="{{ $smallButton }} border border-stone-300 bg-white text-stone-700 hover:bg-stone-50 focus-visible:outline-brand-600">{{ __('editor.library.confirm_no') }}</button>
                        </div>
                    </div>

                    <div x-show="problems[image.uuid]" role="alert" class="flex flex-col gap-1 rounded-md bg-amber-50 p-2 text-xs text-amber-900">
                        <p x-text="problems[image.uuid]?.message"></p>
                        <template x-if="(problems[image.uuid]?.places ?? []).length > 0">
                            <div>
                                <p class="font-medium">{{ __('editor.library.used_in') }}</p>
                                <ul class="list-disc ps-4">
                                    <template x-for="place in problems[image.uuid].places">
                                        <li dir="auto" x-text="place"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </li>
            </template>
        </ul>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-stone-200 pt-4">
            <span x-cloak x-show="multiple" class="me-auto text-sm text-stone-600" x-text="chosenLabel()"></span>
            <x-ui.button variant="secondary" x-on:click="close()">{{ __('editor.library.cancel') }}</x-ui.button>
            <x-ui.button x-cloak x-show="multiple" icon="plus" x-on:click="addChosen()" x-bind:disabled="chosen.length === 0">{{ __('editor.library.add') }}</x-ui.button>
        </div>
    </div>
</x-ui.modal>
