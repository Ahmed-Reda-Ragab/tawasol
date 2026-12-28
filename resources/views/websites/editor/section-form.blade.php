{{--
    The selected section's form: its generated fields (<x-sections.form>), then its
    layout and menu settings. Without JavaScript it submits and the page reloads;
    with it, sectionEditor.save() sends it by fetch (data-editor-form).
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
        x-on:submit.prevent="save()"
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

                <div x-cloak x-show="errors.length > 0" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-medium">{{ __('editor.form.errors') }}</p>
                    <ul class="mt-1 list-disc ps-5">
                        <template x-for="message in errors">
                            <li x-text="message"></li>
                        </template>
                    </ul>
                </div>

                <x-sections.form :type="$selectedType" :content="$selected->content" :locales="$languages" />

                <div class="flex flex-col gap-4 border-t border-stone-200 pt-5">
                    <h3 class="text-sm font-semibold text-stone-900">{{ __('editor.form.look') }}</h3>

                    <x-ui.select
                        name="variant"
                        :label="__('editor.fields.variant')"
                        :value="$selected->variant"
                        :options="collect($selectedType->variants())->mapWithKeys(fn (string $variant): array => [$variant => $labels->variantName($variant)])->all()"
                    />

                    <input type="hidden" name="settings[in_menu]" value="0">
                    <x-ui.checkbox name="settings[in_menu]" :label="__('editor.fields.in_menu')" :hint="__('editor.hints.in_menu')" :checked="$menu->includes($selected)" />
                </div>
            </div>

            <x-slot:footer>
                <p
                    class="me-auto text-sm"
                    role="status"
                    x-text="saveMessage()"
                    x-bind:class="saveState === 'failed' ? 'text-red-700' : 'text-stone-500'"
                ></p>
                <x-ui.button type="submit" x-bind:disabled="saving">{{ __('editor.form.save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>
@endif
