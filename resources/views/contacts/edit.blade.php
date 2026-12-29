{{--
    A contact's details (P3-03): name, email, phone (read into E.164), company and
    lifecycle stage. One column, so it works on a phone.
--}}
@php
    $name = $contact->displayName();
@endphp

<x-layouts::app
    :title="__('crm.contacts.edit.title')"
    :breadcrumbs="[['label' => __('crm.contacts.title'), 'url' => route('contacts.index')], ['label' => $name, 'url' => route('contacts.show', $contact)], ['label' => __('crm.contacts.edit.title')]]"
>
    <x-ui.card class="max-w-xl">
        <form method="POST" action="{{ route('contacts.update', $contact) }}" class="flex flex-col gap-4" data-contact="edit">
            @csrf
            @method('PUT')

            <x-ui.input name="name" :label="__('crm.contacts.edit.name')" :value="$contact->name" maxlength="255" autocomplete="off" dir="auto" />
            <x-ui.input name="email" type="email" :label="__('crm.contacts.edit.email')" :value="$contact->email" maxlength="255" autocomplete="off" inputmode="email" />
            <x-ui.input name="phone" type="tel" :label="__('crm.contacts.edit.phone')" :hint="__('crm.contacts.edit.phone_hint')" :value="$contact->phone ?? $contact->phone_e164" maxlength="50" autocomplete="off" inputmode="tel" />
            <x-ui.input name="company" :label="__('crm.contacts.edit.company')" :value="$contact->company" maxlength="255" autocomplete="off" dir="auto" />
            <x-ui.select
                name="lifecycle_stage"
                :label="__('crm.contacts.edit.lifecycle_stage')"
                :options="collect($stages)->mapWithKeys(static fn ($stage): array => [$stage->value => $stage->label()])->all()"
                :value="$contact->lifecycle_stage"
            />

            <div class="flex flex-wrap justify-end gap-2">
                <x-ui.button :href="route('contacts.show', $contact)" variant="secondary">{{ __('crm.contacts.edit.cancel') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('crm.contacts.edit.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts::app>
