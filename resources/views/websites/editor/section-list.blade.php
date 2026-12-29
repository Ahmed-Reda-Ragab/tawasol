{{--
    The editor's section list. Everything inside #editor-section-list is re-rendered
    by the server and swapped in after a move or a show/hide (sectionEditor.refreshList),
    so the rows, their delete dialogs and the picker's position list stay in step.

    Each button is its own small form, so it works without JavaScript; move and
    show/hide are sent by fetch (data-list-action), the others submit normally.

    $incomplete (section id => list<Locale>): the languages each section misses required
    text in, shown as amber badges; publishing is blocked until they are written (P2-09).
--}}
@php
    $iconButton = 'inline-flex size-8 items-center justify-center rounded-md text-stone-600 hover:bg-stone-100 hover:text-stone-900 focus-visible:outline-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-35';
    $total = $sections->count();
    $incomplete ??= [];
@endphp

<div id="editor-section-list" class="flex flex-col gap-3">
    <div class="flex flex-col gap-1">
        <h2 class="text-base font-semibold text-stone-900">{{ __('editor.list.title') }}</h2>
        <p class="text-sm text-stone-500">{{ $total > 0 ? __('editor.list.intro') : __('editor.list.empty') }}</p>
    </div>

    @if ($total > 0)
        <ol class="flex flex-col gap-2">
            @foreach ($sections as $section)
                @php
                    $name = $labels->sectionName($section, $contentLocale);
                    $title = $labels->title($section, $contentLocale);
                    $isSelected = $selected?->id === $section->id;
                @endphp

                <li
                    data-section-row="{{ $section->id }}"
                    data-type="{{ $section->type }}"
                    data-visible="{{ $section->is_visible ? '1' : '0' }}"
                    data-name="{{ $name }}"
                    @class([
                        'rounded-lg border bg-white shadow-xs',
                        'border-brand-500 ring-2 ring-brand-500/20' => $isSelected,
                        'border-stone-200' => ! $isSelected,
                    ])
                >
                    <a
                        href="{{ route('websites.sections.index', ['website' => $website, 'section' => $section->id]) }}"
                        data-focus-key="select:{{ $section->id }}"
                        @if ($isSelected) aria-current="true" @endif
                        class="flex items-start gap-3 rounded-t-lg px-3 pt-3 pb-2 hover:bg-stone-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <span class="w-5 shrink-0 pt-px text-sm text-stone-400 tabular-nums" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <span class="text-sm font-medium text-stone-900">{{ $labels->typeName($section->type) }}</span>
                            @if ($title !== null)
                                <span class="truncate text-xs text-stone-500" dir="auto">{{ $title }}</span>
                            @endif
                            <span class="sr-only">{{ __('editor.list.position', ['position' => $loop->iteration, 'total' => $total]) }}</span>
                            @if ($isSelected)
                                <span class="sr-only">({{ __('editor.list.selected') }})</span>
                            @endif
                        </span>
                        @if (! $section->is_visible || ! empty($incomplete[$section->id]))
                            <span class="flex shrink-0 flex-col items-end gap-1">
                                @unless ($section->is_visible)
                                    <x-ui.badge>{{ __('editor.list.hidden') }}</x-ui.badge>
                                @endunless
                                @foreach ($incomplete[$section->id] ?? [] as $locale)
                                    <x-ui.badge color="amber" data-incomplete="{{ $locale->value }}">
                                        <x-ui.icon name="warning" class="size-3" />
                                        {{ __('editor.list.incomplete', ['language' => $locale->nativeName()]) }}
                                    </x-ui.badge>
                                @endforeach
                            </span>
                        @endif
                    </a>

                    <div role="group" aria-label="{{ __('editor.list.actions', ['section' => $name]) }}" class="flex items-center gap-0.5 border-t border-stone-100 px-2 py-1">
                        @foreach (['up' => 'chevron-up', 'down' => 'chevron-down'] as $direction => $icon)
                            @php($label = __('editor.list.move_'.$direction, ['section' => $name]))
                            <form method="POST" action="{{ route('websites.sections.position', [$website, $section]) }}" data-list-action="move" x-on:submit.prevent="runListAction($event)">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="direction" value="{{ $direction }}">
                                <button
                                    type="submit"
                                    class="{{ $iconButton }}"
                                    aria-label="{{ $label }}"
                                    title="{{ $label }}"
                                    data-focus-key="{{ $direction }}:{{ $section->id }}"
                                    @disabled($direction === 'up' ? $loop->parent->first : $loop->parent->last)
                                >
                                    <x-ui.icon :name="$icon" class="size-4" />
                                </button>
                            </form>
                        @endforeach

                        @php($label = __($section->is_visible ? 'editor.list.hide' : 'editor.list.show', ['section' => $name]))
                        <form method="POST" action="{{ route('websites.sections.update', [$website, $section]) }}" data-list-action="visibility" x-on:submit.prevent="runListAction($event)">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="is_visible" value="{{ $section->is_visible ? '0' : '1' }}">
                            <button type="submit" class="{{ $iconButton }}" aria-label="{{ $label }}" title="{{ $label }}" data-focus-key="visibility:{{ $section->id }}">
                                <x-ui.icon :name="$section->is_visible ? 'eye-slash' : 'eye'" class="size-4" />
                            </button>
                        </form>

                        @php($label = __('editor.list.duplicate', ['section' => $name]))
                        <form method="POST" action="{{ route('websites.sections.copy', [$website, $section]) }}">
                            @csrf
                            <button type="submit" class="{{ $iconButton }}" aria-label="{{ $label }}" title="{{ $label }}" data-focus-key="duplicate:{{ $section->id }}">
                                <x-ui.icon name="document-duplicate" class="size-4" />
                            </button>
                        </form>

                        @php($label = __('editor.list.delete', ['section' => $name]))
                        <form id="delete-section-{{ $section->id }}" method="POST" action="{{ route('websites.sections.destroy', [$website, $section]) }}" class="ms-auto">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="{{ $iconButton }} hover:bg-red-50 hover:text-red-700"
                                aria-label="{{ $label }}"
                                title="{{ $label }}"
                                data-focus-key="delete:{{ $section->id }}"
                                x-on:click.prevent="$dispatch('open-modal', @js('delete-section-'.$section->id))"
                            >
                                <x-ui.icon name="trash" class="size-4" />
                            </button>
                        </form>
                    </div>

                    <x-ui.modal :name="'delete-section-'.$section->id" :title="__('editor.delete.title')" max-width="sm">
                        <p class="text-sm text-stone-600">{{ __('editor.delete.confirm', ['section' => $name]) }}</p>

                        <x-slot:footer>
                            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-section-{{ $section->id }}')">{{ __('editor.delete.cancel') }}</x-ui.button>
                            <x-ui.button variant="danger" type="submit" :form="'delete-section-'.$section->id">{{ __('editor.delete.submit') }}</x-ui.button>
                        </x-slot:footer>
                    </x-ui.modal>
                </li>
            @endforeach
        </ol>
    @endif

    <x-ui.button variant="secondary" icon="plus" class="w-full" x-on:click="openPicker()">{{ __('editor.list.add') }}</x-ui.button>

    @include('websites.editor.add-section')
</div>
