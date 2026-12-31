{{--
    A list field (RepeaterField, GalleryField): one card per item, rendered once for every
    language. Alpine: repeaterField (resources/js/editor/fields/repeater.js).

    <x-sections.repeater :field="$field" :content="$section->content" :locales="$locales" :images="$images" :media="$media" />

    - Items are added, removed, moved up and down with buttons, and collapsed; every action
      works from the keyboard and is announced.
    - Each item keeps a stable id (SectionForm::editorItems; new items get a ULID in the
      browser) and posts it in every language: content[{lang}][key][i][id]. Shared parts
      (image, icon, number, link, toggle, option) post once, in the first language; translated
      parts post in each language and show in the language of the open tab.
    - A gallery adds bulk upload (one file after another, each with its status) and choosing
      several images from the library; each image becomes an item.
    - A form's questions add ready-made ones: a button per ready-made form (S28).
--}}
@props([
    'field',
    'content' => [],
    'locales' => [],
    'images' => [],
    'media' => null,
])

@php
    $locales = array_values($locales);
    $first = $locales[0];
    $codes = array_map(static fn (\App\Enums\Locale $locale): string => $locale->value, $locales);
    $isGallery = $field->type() === 'gallery';
    $readyForms = $field instanceof \App\Modules\Sites\DTOs\Fields\QuestionsField && $field->readyForms
        ? app(\App\Modules\Sites\Services\ReadyForms::class)->forEditor($locales)
        : [];
    $content = is_array($content) ? $content : [];

    $imageKeys = [];
    $summaryKey = null;
    $blankShared = [];
    $blankTranslated = array_fill_keys($codes, []);

    foreach ($field->fields as $sub) {
        if ($sub->type() === 'image') {
            $imageKeys[] = $sub->key;
        }

        if ($sub->translatable()) {
            $summaryKey ??= in_array($sub->type(), ['text', 'textarea'], true) ? $sub->key : null;

            foreach ($codes as $code) {
                $blankTranslated[$code][$sub->key] = '';
            }

            continue;
        }

        $blankShared[$sub->key] = match ($sub->type()) {
            'toggle' => false,
            'select' => (string) array_key_first($sub->options),
            'image' => null,
            default => '',
        };
    }

    $items = array_map(static function (array $item) use ($imageKeys, $images): array {
        $thumbs = [];

        foreach ($imageKeys as $imageKey) {
            $uuid = $item['shared'][$imageKey] ?? null;
            $thumbs[$imageKey] = is_string($uuid) ? ($images[$uuid]['thumb_url'] ?? null) : null;
        }

        return [...$item, 'thumbs' => $thumbs];
    }, app(\App\Modules\Sites\Services\SectionForm::class)->editorItems($field, $content, $locales));

    $config = [
        'key' => $field->key,
        'prefix' => \App\Modules\Sites\Services\SectionForm::PREFIX,
        'idKey' => \App\Modules\Sites\DTOs\Fields\RepeaterField::ID_KEY,
        'first' => $first->value,
        'max' => $field->maxItems,
        'gallery' => $isGallery,
        'items' => $items,
        'blank' => ['shared' => $blankShared, 'translated' => $blankTranslated],
        'imageKeys' => $imageKeys,
        'summaryKey' => $summaryKey,
        'readyForms' => $readyForms,
        'media' => $media,
        'messages' => [
            'item' => __($isGallery ? 'editor.gallery.image' : 'editor.items.item'),
            'added' => __('editor.items.added'),
            'removed' => __('editor.items.removed'),
            'moveUp' => __('editor.items.move_up'),
            'moveDown' => __('editor.items.move_down'),
            'moved' => __('editor.items.moved'),
            'remove' => __('editor.items.remove'),
            'count' => __($isGallery ? 'editor.gallery.count' : 'editor.items.count'),
            'readyAdded' => __('editor.questions.ready_added'),
            'full' => __($isGallery ? 'editor.gallery.full' : 'editor.items.full'),
            'queued' => __('editor.gallery.queued'),
            'uploading' => __('editor.gallery.uploading'),
        ],
    ];

    $iconButton = 'inline-flex size-8 shrink-0 items-center justify-center rounded-md text-stone-600 hover:bg-stone-100 hover:text-stone-900 focus-visible:outline-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-35';
    $accept = implode(',', \App\Modules\Sites\Models\Website::IMAGE_TYPES);
@endphp

<fieldset
    x-data="repeaterField(@js($config))"
    x-on:image-library-picked.window="onPicked($event.detail)"
    x-on:image-library-deleted.window="onDeleted($event.detail)"
    data-repeater="{{ $field->key }}"
    @if ($isGallery) data-gallery @endif
    class="flex min-w-0 flex-col gap-3"
>
    <legend class="mb-1.5 text-sm font-medium text-stone-800 first-letter:uppercase">
        {{ __($field->label) }}
        @if ($field->required)
            <span class="text-red-600" aria-hidden="true">*</span>
        @endif
    </legend>

    @if ($field->hint)
        <p class="-mt-1 text-sm text-stone-500">{{ __($field->hint) }}</p>
    @endif

    <p class="sr-only" aria-live="polite" x-text="announcement"></p>

    @if ($isGallery && $media !== null)
        <div
            x-on:dragenter.prevent="dragging = true"
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave.self="dragging = false"
            x-on:drop.prevent="drop($event)"
            x-bind:class="dragging ? 'border-brand-500 bg-brand-50' : 'border-stone-300 bg-white'"
            class="flex flex-col items-center gap-3 rounded-lg border border-dashed border-stone-300 p-4 text-center"
        >
            <x-ui.icon name="photo" class="size-8 text-stone-400" />
            <p class="text-sm text-stone-600">{{ __('editor.gallery.drop') }} {{ __('editor.image.formats', ['max' => $media['maxMegabytes']]) }}</p>
            <div class="flex flex-wrap justify-center gap-2">
                <x-ui.button size="sm" variant="secondary" icon="arrow-up-tray" data-field-focus x-on:click="$refs.files.click()" x-bind:disabled="full">{{ __('editor.gallery.upload') }}</x-ui.button>
                <x-ui.button size="sm" variant="secondary" icon="photo" x-on:click="openLibrary(null)" x-bind:disabled="full">{{ __('editor.gallery.library') }}</x-ui.button>
            </div>
            <input type="file" multiple x-ref="files" accept="{{ $accept }}" class="sr-only" tabindex="-1" aria-hidden="true" x-on:change="pickFiles($event)">
        </div>

        <ul x-cloak x-show="uploads.length > 0" class="flex flex-col gap-2" data-gallery-uploads>
            <template x-for="upload in uploads" :key="upload.uid">
                <li class="flex items-start gap-3 rounded-lg border border-stone-200 bg-white px-3 py-2 text-sm">
                    <x-ui.icon name="photo" class="mt-0.5 size-4 text-stone-400" />
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <p class="truncate text-stone-800" dir="auto" x-text="uploadLabel(upload)"></p>
                        <div x-show="upload.status === 'uploading'" class="h-1.5 overflow-hidden rounded-full bg-stone-200">
                            <div class="h-full rounded-full bg-brand-500 transition-[width]" x-bind:style="`width: ${upload.progress}%`"></div>
                        </div>
                        <p x-show="upload.error" x-text="upload.error" class="text-red-600"></p>
                    </div>
                    <x-ui.button size="sm" variant="ghost" x-show="upload.status === 'failed'" x-on:click="dismissUpload(upload)">{{ __('editor.gallery.dismiss') }}</x-ui.button>
                </li>
            </template>
        </ul>
    @endif

    <p x-show="items.length === 0" @if ($items !== []) x-cloak @endif class="text-sm text-stone-500">{{ __($isGallery ? 'editor.gallery.empty' : 'editor.items.empty') }}</p>

    <ol @class(['grid gap-3', 'sm:grid-cols-2' => $isGallery])>
        <template x-for="(item, index) in items" :key="item.id">
            <li x-bind:data-item="item.id" class="flex min-w-0 flex-col rounded-lg border border-stone-200 bg-white shadow-xs">
                <div class="flex items-center gap-0.5 border-b border-stone-100 px-1.5 py-1">
                    <button
                        type="button"
                        data-item-action="toggle"
                        x-on:click="item.open = ! item.open"
                        x-bind:aria-expanded="item.open.toString()"
                        x-bind:aria-controls="bodyId(item)"
                        class="flex min-w-0 flex-1 items-center gap-2 rounded-md px-1.5 py-1 text-start hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-brand-600"
                    >
                        <x-ui.icon name="chevron-down" class="size-4 text-stone-500 transition-transform" x-bind:class="item.open ? '' : '-rotate-90 rtl:rotate-90'" />
                        <span class="shrink-0 text-sm font-medium text-stone-900" x-text="itemLabel(index)"></span>
                        <span class="min-w-0 truncate text-xs text-stone-500" dir="auto" x-text="summary(item)"></span>
                    </button>

                    <button type="button" data-item-action="up" class="{{ $iconButton }}" x-on:click="move(index, -1)" x-bind:disabled="index === 0" x-bind:aria-label="label('moveUp', index)" x-bind:title="label('moveUp', index)">
                        <x-ui.icon name="chevron-up" class="size-4" />
                    </button>
                    <button type="button" data-item-action="down" class="{{ $iconButton }}" x-on:click="move(index, 1)" x-bind:disabled="index === items.length - 1" x-bind:aria-label="label('moveDown', index)" x-bind:title="label('moveDown', index)">
                        <x-ui.icon name="chevron-down" class="size-4" />
                    </button>
                    <button type="button" data-item-action="remove" class="{{ $iconButton }} hover:bg-red-50 hover:text-red-700" x-on:click="remove(index)" x-bind:aria-label="label('remove', index)" x-bind:title="label('remove', index)">
                        <x-ui.icon name="trash" class="size-4" />
                    </button>
                </div>

                @foreach ($codes as $code)
                    <input type="hidden" x-bind:name="name(@js($code), index, @js(\App\Modules\Sites\DTOs\Fields\RepeaterField::ID_KEY))" x-bind:value="item.id">
                @endforeach

                <div x-show="item.open" x-bind:id="bodyId(item)" x-on:editor-reveal="item.open = true" class="flex flex-col gap-4 p-3">
                    @foreach ($field->fields as $sub)
                        @if ($sub->translatable())
                            @foreach ($locales as $locale)
                                <div x-show="isActive(@js($locale->value))" x-on:editor-reveal="tabbed && select(@js($locale->value))">
                                    <x-sections.item-field :field="$sub" :language="$locale" :first="$first->value" :show-language="count($locales) > 1" />
                                </div>
                            @endforeach
                        @else
                            <x-sections.item-field :field="$sub" :first="$first->value" :media="$media !== null" :gallery="$isGallery" />
                        @endif
                    @endforeach
                </div>
            </li>
        </template>
    </ol>

    <div class="flex flex-wrap items-center gap-3">
        @unless ($isGallery)
            <x-ui.button size="sm" variant="secondary" icon="plus" data-field-focus x-on:click="add()" x-bind:disabled="full">{{ __('editor.items.add') }}</x-ui.button>
        @endunless
        <span class="text-xs text-stone-500 tabular-nums" x-text="countLabel()"></span>
    </div>

    @if ($readyForms !== [])
        <div role="group" aria-labelledby="ready-forms-{{ $field->key }}" class="flex flex-col gap-2 rounded-lg border border-dashed border-stone-300 p-3" data-ready-forms>
            <p id="ready-forms-{{ $field->key }}" class="text-sm font-medium text-stone-800">{{ __('editor.questions.ready') }}</p>
            <p class="text-sm text-stone-500">{{ __('editor.questions.ready_hint') }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($readyForms as $readyForm)
                    <x-ui.button size="sm" variant="secondary" icon="plus" data-ready-form="{{ $readyForm['key'] }}" x-on:click="addReadyForm($el.dataset.readyForm)" x-bind:disabled="! canAddReadyForm($el.dataset.readyForm)">{{ $readyForm['label'] }}</x-ui.button>
                @endforeach
            </div>
        </div>
    @endif

    @if ($imageKeys !== [] && $media !== null)
        <input type="file" x-ref="itemFile" accept="{{ $accept }}" class="sr-only" tabindex="-1" aria-hidden="true" x-on:change="pickItemFile($event)">
    @endif
</fieldset>
