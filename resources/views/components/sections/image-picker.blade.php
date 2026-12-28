{{--
    An image field (ImageField): the current image or an empty slot, upload by drag and drop
    or the file picker (with progress and errors inline), "choose from library", replace and
    remove. The chosen image's uuid is the value of a hidden input with the field's name, so
    the form posts it like any other field. Alpine: imagePicker (resources/js/editor/fields/image.js).

    <x-sections.image-picker name="content[ar][image]" :label="__('…')" :value="$uuid" :image="$images[$uuid] ?? null" :media="$media" />

    - $image: the library JSON of the current image (thumb_url, name), for its thumbnail.
    - $media: the library config built by <x-sections.form>; without it only the hidden
      input and a note are shown.
--}}
@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'required' => false,
    'image' => null,
    'media' => null,
])

@php
    $id = (new \App\Support\Forms\FieldName($name))->id();
    $state = [
        'uuid' => filled($value) ? $value : null,
        'thumb' => $image['thumb_url'] ?? null,
        'name' => $image['name'] ?? null,
    ];
@endphp

<div
    @if ($media !== null)
        x-data="imagePicker(@js($state), @js($media))"
        x-on:image-library-picked.window="onPicked($event.detail)"
        x-on:image-library-deleted.window="onDeleted($event.detail)"
    @endif
    data-image-picker
    class="@container flex flex-col gap-2"
>
    <span id="{{ $id }}-label" class="text-sm font-medium text-stone-800 first-letter:uppercase">
        {{ $label }}
        @if ($required)
            <span class="text-red-600" aria-hidden="true">*</span>
        @endif
    </span>

    <input type="hidden" name="{{ $name }}" value="{{ $value }}" @if ($media !== null) x-ref="input" x-bind:value="uuid ?? ''" @endif>

    @if ($media === null)
        <p class="text-sm text-stone-500">{{ __('sections.image_coming') }}</p>
    @else
        <div
            role="group"
            aria-labelledby="{{ $id }}-label"
            @if ($hint) aria-describedby="{{ $id }}-hint" @endif
            x-on:dragenter.prevent="dragging = true"
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave.self="dragging = false"
            x-on:drop.prevent="drop($event)"
            x-bind:class="dragging ? 'border-brand-500 bg-brand-50' : 'border-stone-300 bg-white'"
            class="flex flex-col gap-3 rounded-lg border border-dashed border-stone-300 p-3 @sm:flex-row @sm:items-center"
        >
            <div class="relative flex h-32 w-full shrink-0 items-center justify-center overflow-hidden rounded-md bg-stone-100 @sm:size-24">
                <img x-cloak x-show="thumb" x-bind:src="thumb" alt="" class="size-full object-contain @sm:object-cover">
                <x-ui.icon name="photo" class="size-8 text-stone-400" x-show="! thumb" />
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-2">
                <p class="truncate text-sm text-stone-800" dir="auto">
                    <span x-show="uuid" x-text="name"></span>
                    <span x-show="! uuid">{{ __('editor.image.empty') }}</span>
                </p>
                <p class="text-xs text-stone-500">{{ __('editor.image.drop') }} {{ __('editor.image.formats', ['max' => $media['maxMegabytes']]) }}</p>

                <div x-cloak x-show="busy" class="h-1.5 w-full overflow-hidden rounded-full bg-stone-200" role="progressbar" aria-labelledby="{{ $id }}-label" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress">
                    <div class="h-full rounded-full bg-brand-500 transition-[width]" x-bind:style="`width: ${progress}%`"></div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button size="sm" variant="secondary" icon="arrow-up-tray" class="whitespace-nowrap" data-field-focus x-ref="upload" x-on:click="$refs.file.click()" x-bind:disabled="busy">
                        <span x-text="uuid ? @js(__('editor.image.replace')) : @js(__('editor.image.upload'))">{{ filled($value) ? __('editor.image.replace') : __('editor.image.upload') }}</span>
                    </x-ui.button>
                    <x-ui.button size="sm" variant="secondary" icon="photo" class="whitespace-nowrap" x-on:click="openLibrary()" x-bind:disabled="busy">{{ __('editor.image.library') }}</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" icon="trash" class="whitespace-nowrap" x-cloak x-show="uuid" x-on:click="remove()" x-bind:disabled="busy">{{ __('editor.image.remove') }}</x-ui.button>
                </div>
            </div>

            <input type="file" x-ref="file" accept="{{ implode(',', $media['types']) }}" class="sr-only" tabindex="-1" aria-hidden="true" x-on:change="pick($event)">
        </div>

        <p x-cloak x-show="error" x-text="error" class="text-sm text-red-600"></p>
        <p class="sr-only" aria-live="polite" x-text="status"></p>
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-stone-500">{{ $hint }}</p>
    @endif
</div>
