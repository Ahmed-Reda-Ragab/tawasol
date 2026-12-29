{{--
    The editor's Undo button (P2-01): takes back the newest change to the website's sections
    (SectionUndoController). Its label says which change; it is disabled when there is none.
    A plain form, so it works without JavaScript; sectionEditor also submits it on Ctrl/Cmd+Z
    outside text fields, and its unsaved-changes guard asks first when the form has unsaved
    changes. The selected section is sent along, to stay selected after undoing an add.
    $undo: ['label' => …] for the newest change, or null.
--}}
@php
    $undoLabel = $undo['label'] ?? __('editor.undo.nothing');
@endphp

<form id="editor-undo-form" method="POST" action="{{ route('websites.undo.store', $website) }}">
    @csrf
    @if ($selected !== null)
        <input type="hidden" name="section" value="{{ $selected->id }}">
    @endif
    <x-ui.button
        type="submit"
        variant="ghost"
        icon="arrow-uturn-start"
        :disabled="$undo === null"
        aria-label="{{ $undoLabel }}"
        title="{{ $undoLabel }}"
        aria-keyshortcuts="Control+Z Meta+Z"
        data-editor-undo
    >{{ __('editor.undo.button') }}</x-ui.button>
</form>
