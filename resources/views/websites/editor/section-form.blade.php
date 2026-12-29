{{--
    The selected section's form, in two tabs: Content (its generated fields, <x-sections.form>,
    and for a section that lists profile items the items to show, websites/editor/items) and
    Look (layout, background tone and menu, websites/editor/look). Without JavaScript it
    submits and the page reloads; with it, sectionEditor saves it by fetch (data-editor-form):
    about 1.5 s after the last change, or at once with the Save button.

    A 422 error shows under its field ([data-field] holds the error key) and counts on the tab
    that holds the field; a manual save focuses the first one.
--}}
@if ($selected === null)
    <x-ui.empty-state icon="sparkles" :title="__('editor.form.empty_title')" :description="__('editor.form.empty_body')">
        <x-ui.button icon="plus" x-on:click="openPicker()">{{ __('editor.list.add') }}</x-ui.button>
    </x-ui.empty-state>
@elseif ($selectedType === null)
    <x-ui.card :title="$labels->sectionName($selected, $contentLocale)">
        <p class="text-sm text-stone-600">{{ __('editor.form.unknown_type') }}</p>
    </x-ui.card>
@else
    <form
        method="POST"
        action="{{ route('websites.sections.update', [$website, $selected]) }}"
        data-editor-form
        data-section-id="{{ $selected->id }}"
        novalidate
        x-on:submit.prevent="save({ manual: true })"
        x-on:input="markDirty()"
        x-on:change="markDirty()"
        x-on:click="followContentLanguage()"
        x-on:keyup="followContentLanguage()"
    >
        @csrf
        @method('PUT')

        <x-ui.card
            :title="__('editor.form.title', ['section' => $labels->sectionName($selected, $contentLocale)])"
            :description="$labels->typeDescription($selected->type)"
        >
            <div class="flex flex-col gap-6">
                @unless ($selected->is_visible)
                    <p class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        <x-ui.icon name="eye-slash" class="mt-0.5 size-4" />
                        {{ __('editor.form.hidden_note') }}
                    </p>
                @endunless

                <div x-cloak x-show="errors.length > 0 || fieldErrorCount > 0" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-medium">{{ __('editor.form.errors') }}</p>
                    <ul x-show="errors.length > 0" class="mt-1 list-disc ps-5">
                        <template x-for="message in errors">
                            <li x-text="message"></li>
                        </template>
                    </ul>
                </div>

                <x-ui.tabs
                    :tabs="['content' => __('editor.content.content'), 'look' => __('editor.content.look')]"
                    :label="__('editor.content.tabs')"
                    badges
                    data-editor-tabs
                >
                    <x-ui.tab-panel name="content" x-on:editor-reveal="select('content')">
                        <x-sections.form :type="$selectedType" :content="$selected->content" :locales="$languages" :website="$website" :images="$images" />
                        @if ($selectedType instanceof \App\Modules\Sites\Contracts\ChoosesItems)
                            @include('websites.editor.items')
                        @endif
                    </x-ui.tab-panel>

                    <x-ui.tab-panel name="look" x-on:editor-reveal="select('look')">
                        @include('websites.editor.look')
                    </x-ui.tab-panel>
                </x-ui.tabs>
            </div>

            <x-slot:footer>
                <p
                    class="me-auto text-sm"
                    role="status"
                    aria-live="polite"
                    data-save-status
                    x-text="saveMessage()"
                    x-bind:class="saveState === 'failed' ? 'text-red-700' : 'text-stone-500'"
                ></p>
                <x-ui.button type="submit" x-bind:disabled="saving">{{ __('editor.form.save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>
@endif
