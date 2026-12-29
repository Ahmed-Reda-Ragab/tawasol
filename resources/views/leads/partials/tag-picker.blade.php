{{--
    The tags on a lead or a contact (P3-07): the current ones, then an "Edit
    tags" disclosure with a checkbox per workspace tag and a field for a new one.
    A <details> disclosure, so it works from the keyboard and without JavaScript.

    $action: the tags update route · $selected: the record's tags · $tags: the
    workspace's tags · $idPrefix: keeps the checkbox ids unique on the page.
--}}
@php
    $selectedIds = $selected->modelKeys();
@endphp

<div class="flex flex-col gap-3" data-tags="picker">
    @if ($selected->isEmpty())
        <p class="text-sm text-stone-500">{{ __('crm.tags.none') }}</p>
    @else
        @include('leads.partials.tag-badges', ['tags' => $selected])
    @endif

    <details class="group" @if ($errors->has('tags') || $errors->has('tags.*') || $errors->has('new_tag')) open @endif>
        <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded text-sm font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
            <x-ui.icon name="tag" class="size-4" />
            {{ __('crm.tags.edit') }}
        </summary>

        <form method="POST" action="{{ $action }}" class="mt-3 flex flex-col gap-3">
            @csrf
            @method('PUT')

            @if ($tags->isNotEmpty())
                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 text-sm font-medium text-stone-700">{{ __('crm.tags.choose') }}</legend>
                    @foreach ($tags as $tag)
                        <label class="flex items-center gap-2 text-sm text-stone-800" for="{{ $idPrefix }}-tag-{{ $tag->id }}">
                            <input
                                type="checkbox"
                                name="tags[]"
                                value="{{ $tag->id }}"
                                id="{{ $idPrefix }}-tag-{{ $tag->id }}"
                                @checked(in_array($tag->id, $selectedIds, true))
                                class="size-4 rounded border-stone-300 text-brand-600 focus:outline-2 focus:outline-brand-500/25"
                            >
                            <x-ui.badge :color="$tag->color" dir="auto">{{ $tag->name }}</x-ui.badge>
                        </label>
                    @endforeach
                    <x-ui.error for="tags" />
                    <x-ui.error for="tags.*" />
                </fieldset>
            @endif

            <x-ui.input
                name="new_tag"
                :id="$idPrefix.'-new-tag'"
                :label="__('crm.tags.new_tag')"
                :hint="__('crm.tags.new_tag_hint')"
                maxlength="{{ \App\Modules\Crm\Models\Tag::NAME_MAX_LENGTH }}"
                dir="auto"
            />

            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button type="submit" size="sm">{{ __('crm.tags.save') }}</x-ui.button>
                <a href="{{ route('tags.index') }}" class="text-sm font-medium text-stone-600 hover:underline">{{ __('crm.tags.manage') }}</a>
            </div>
        </form>
    </details>
</div>
