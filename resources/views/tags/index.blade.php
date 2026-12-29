{{--
    The workspace's tags (P3-07): add one, then rename, recolor or delete each.
    Deleting a tag takes it off every contact and lead, after a confirmation.
    Each row's edit form is a <details> disclosure, so it works from the keyboard
    and without JavaScript.
--}}
@php
    $colorOptions = collect($colors)->mapWithKeys(static fn (string $color): array => [$color => __('crm.tags.colors.'.$color)])->all();
@endphp

<x-layouts::app help="crm"
    :title="__('crm.tags.title')"
    :breadcrumbs="[['label' => __('crm.title'), 'url' => route('leads.index')], ['label' => __('crm.tags.title')]]"
>
    @include('leads.partials.crm-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __('crm.tags.intro') }}</p>

    <x-ui.card :title="__('crm.tags.add_title')">
        <form method="POST" action="{{ route('tags.store') }}" class="grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-end" data-tags="create">
            @csrf

            <x-ui.input
                name="name"
                :label="__('crm.tags.name')"
                required
                maxlength="{{ \App\Modules\Crm\Models\Tag::NAME_MAX_LENGTH }}"
                dir="auto"
            />
            <x-ui.select name="color" :label="__('crm.tags.color')" :options="$colorOptions" :value="$colors[0]" />

            <x-ui.button type="submit" icon="plus">{{ __('crm.tags.add') }}</x-ui.button>
        </form>
    </x-ui.card>

    @if ($tags->isEmpty())
        <x-ui.empty-state icon="tag" :title="__('crm.tags.empty_title')" :description="__('crm.tags.empty_body')" />
    @else
        <div x-data="{ deleteUrl: '', deleteName: '' }">
            <ul class="flex flex-col divide-y divide-stone-100 rounded-xl border border-stone-200 bg-white" aria-label="{{ __('crm.tags.title') }}" data-tags="list">
                @foreach ($tags as $tag)
                    <li class="flex flex-col gap-3 px-4 py-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <x-ui.badge :color="$tag->color" dir="auto">{{ $tag->name }}</x-ui.badge>
                            <span class="text-sm text-stone-500">{{ __('crm.tags.usage', ['leads' => $tag->leads_count, 'contacts' => $tag->contacts_count]) }}</span>

                            @php
                                $bag = $errors->getBag('tag-'.$tag->id);
                                $fieldId = 'tag-'.$tag->id;
                                $fieldClasses = 'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-stone-900 shadow-xs focus:outline-2 border-stone-300 focus:border-brand-500 focus:outline-brand-500/25';
                            @endphp

                            <details class="group ms-auto w-full sm:w-auto" @if ($bag->any()) open @endif>
                                <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded text-sm font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                                    <x-ui.icon name="pencil-square" class="size-4" />
                                    {{ __('crm.tags.rename') }}<span class="sr-only">: {{ $tag->name }}</span>
                                </summary>

                                <div class="mt-3 flex flex-col gap-3 sm:w-96">
                                    <form method="POST" action="{{ route('tags.update', $tag) }}" class="flex flex-col gap-3">
                                        @csrf
                                        @method('PUT')

                                        <div class="flex flex-col gap-1.5">
                                            <x-ui.label :for="$fieldId.'-name'" :required="true">{{ __('crm.tags.name') }}</x-ui.label>
                                            <input
                                                type="text"
                                                name="name"
                                                id="{{ $fieldId }}-name"
                                                value="{{ $bag->any() ? old('name') : $tag->name }}"
                                                required
                                                maxlength="{{ \App\Modules\Crm\Models\Tag::NAME_MAX_LENGTH }}"
                                                dir="auto"
                                                @if ($bag->has('name')) aria-invalid="true" aria-describedby="{{ $fieldId }}-name-error" @endif
                                                class="{{ $fieldClasses }}"
                                            >
                                            <x-ui.error for="name" :id="$fieldId.'-name-error'" :bag="'tag-'.$tag->id" />
                                        </div>

                                        <div class="flex flex-col gap-1.5">
                                            <x-ui.label :for="$fieldId.'-color'">{{ __('crm.tags.color') }}</x-ui.label>
                                            <select name="color" id="{{ $fieldId }}-color" class="{{ $fieldClasses }}">
                                                @foreach ($colorOptions as $color => $colorName)
                                                    <option value="{{ $color }}" @selected($color === $tag->color)>{{ $colorName }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <x-ui.button type="submit" size="sm">{{ __('crm.tags.save') }}</x-ui.button>
                                        </div>
                                    </form>

                                    <form method="POST" action="{{ route('tags.destroy', $tag) }}">
                                        @csrf
                                        @method('DELETE')

                                        <x-ui.button
                                            type="submit"
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-red-700"
                                            x-on:click.prevent="deleteUrl = $el.form.action; deleteName = @js($tag->name); $dispatch('open-modal', 'delete-tag')"
                                        >
                                            {{ __('crm.tags.delete') }}<span class="sr-only">: {{ $tag->name }}</span>
                                        </x-ui.button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    </li>
                @endforeach
            </ul>

            <x-ui.modal name="delete-tag" :title="__('crm.tags.delete_title')" max-width="sm">
                <p x-text="@js(__('crm.tags.delete_body')).replace(':name', deleteName)"></p>

                <form method="POST" x-bind:action="deleteUrl" id="delete-tag-form">
                    @csrf
                    @method('DELETE')
                </form>

                <x-slot:footer>
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-tag')">{{ __('crm.tags.keep') }}</x-ui.button>
                    <x-ui.button variant="danger" type="submit" form="delete-tag-form">{{ __('crm.tags.delete') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.modal>
        </div>
    @endif
</x-layouts::app>
