{{--
    The section editor (P1-07). Three panels in a row from lg up (sections, form,
    preview) and the same three as tabs below it. Flex in logical order, so RTL
    mirrors it. Alpine: sectionEditor in resources/js/editor.js.

    Partials in websites/editor/: section-list (swapped in by fetch after a move or a
    show/hide, so it holds the add-section picker and the delete dialogs too),
    section-form (with its Look tab, look), preview, add-section and wireframe.

    The unsaved-changes dialog below opens when the owner leaves the page or picks another
    section before the latest changes are saved (sectionEditor's guard part).

    The header holds the Undo button (websites/editor/undo, also Ctrl/Cmd+Z) and the publish
    control. Both are [data-editor-region]s: refreshList swaps them in from the server after
    every save and list change, so "unpublished changes" and the undo label stay current.
--}}
@php
    $contentLocale = $languages[0];
    $editorConfig = [
        'sectionId' => $selected?->id,
        'listUrl' => route('websites.sections.index', ['website' => $website, 'section' => $selected?->id, 'panel' => 'sections']),
        'previewUrls' => $previewUrls,
        'livePreviewUrl' => $selected !== null && $selectedType !== null ? route('websites.sections.preview', [$website, $selected]) : null,
        'deviceKey' => 'tawasol.editor.device.'.auth()->id(),
        'language' => $contentLocale->value,
        'announcement' => is_string(session('status')) ? session('status') : null,
        'messages' => [
            'saving' => __('editor.form.saving'),
            'saved' => __('editor.form.saved'),
            'notSaved' => __('editor.form.not_saved'),
            'unsaved' => __('editor.form.unsaved'),
            'failed' => __('editor.form.failed'),
            'moved' => __('editor.status.moved'),
            'shown' => __('editor.status.shown'),
            'hidden' => __('editor.status.hidden'),
        ],
    ];
    $panels = [
        'sections' => __('editor.panels.sections'),
        'form' => __('editor.panels.form'),
        'preview' => __('editor.panels.preview'),
    ];
    $panelViews = [
        'sections' => 'websites.editor.section-list',
        'form' => 'websites.editor.section-form',
        'preview' => 'websites.editor.preview',
    ];
@endphp

<x-layouts::app
    help="editor-sections"
    wide
    :title="$website->name"
    :breadcrumbs="[['label' => __('websites.title'), 'url' => route('websites.index')], ['label' => $website->name, 'url' => route('websites.show', $website)], ['label' => __('editor.title')]]"
>
    <x-slot:actions>
        <div id="editor-undo" data-editor-region class="contents">
            @include('websites.editor.undo')
        </div>
        <x-ui.button variant="ghost" :href="route('websites.show', $website)" icon="chevron-start">{{ __('editor.back') }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('websites.themes', $website)" icon="swatch">{{ __('editor.themes') }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('websites.preview', $website)" target="_blank" icon="eye">{{ __('editor.open_preview') }}</x-ui.button>
        @isset($publication)
            <div id="editor-publish" data-editor-region class="contents">
                @include('websites.partials.publish-control', ['website' => $website, 'publication' => $publication])
            </div>
        @endisset
    </x-slot:actions>

    <div x-data="sectionEditor(@js($editorConfig))" class="flex flex-col gap-4">
        <p class="sr-only" role="status" aria-live="polite" aria-atomic="true" x-text="announcement"></p>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-medium">{{ __('editor.form.errors') }}</p>
                <ul class="mt-1 list-disc ps-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Below lg the tab list switches panels; from lg up it is hidden and all three panels show. --}}
        <x-ui.modal name="unsaved-changes" :title="__('editor.guard.title')" max-width="sm">
            <p class="text-sm text-stone-600">{{ __('editor.guard.body') }}</p>

            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="guardStay()">{{ __('editor.guard.stay') }}</x-ui.button>
                <x-ui.button variant="secondary" x-on:click="guardDiscard()">{{ __('editor.guard.discard') }}</x-ui.button>
                <x-ui.button x-on:click="guardSave()" x-bind:disabled="saving">{{ __('editor.guard.save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        <x-ui.tabs :tabs="$panels" :active="$panel" :label="__('editor.panels.label')" class="lg:[&>[role=tablist]]:hidden">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
                @foreach ($panelViews as $name => $panelView)
                    <section
                        role="tabpanel"
                        aria-label="{{ $panels[$name] }}"
                        x-bind:id="$id('panel', @js($name))"
                        x-bind:class="{ 'max-lg:hidden': ! isActive(@js($name)) }"
                        @class([
                            'flex min-w-0 flex-col gap-4',
                            'max-lg:hidden' => $panel !== $name,
                            'lg:sticky lg:top-20 lg:max-h-[calc(100dvh-6rem)] lg:w-72 lg:shrink-0 lg:overflow-y-auto lg:p-0.5 xl:w-80' => $name === 'sections',
                            'lg:flex-1' => $name === 'form',
                            'lg:sticky lg:top-20 lg:flex-1' => $name === 'preview',
                        ])
                    >
                        @include($panelView)
                    </section>
                @endforeach
            </div>
        </x-ui.tabs>
    </div>
</x-layouts::app>
