{{--
    Writes a note on a lead or a contact (P3-04). $action: the store route.
--}}
<form method="POST" action="{{ $action }}" class="flex flex-col gap-2" data-notes="form">
    @csrf

    <x-ui.textarea
        name="body"
        :label="__('crm.notes.add_label')"
        :hint="__('crm.notes.private_hint')"
        rows="3"
        required
        maxlength="{{ \App\Modules\Crm\Models\CrmNote::BODY_MAX_LENGTH }}"
        dir="auto"
    />

    <div>
        <x-ui.button type="submit" size="sm" icon="plus">{{ __('crm.notes.add') }}</x-ui.button>
    </div>
</form>
