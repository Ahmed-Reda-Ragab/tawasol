{{--
    Add a lead by hand (P3-06): someone who called, walked in or wrote on WhatsApp.
    One column, phone first: the name, a phone or an email, then optionally the
    service, how they came, a first note and the status. A person already among the contacts (same
    email or phone) gets the new lead on their contact. Nobody is alerted.
--}}
<x-layouts::app help="crm"
    :title="__('crm.manual.title')"
    :breadcrumbs="[['label' => __('crm.title'), 'url' => route('leads.index')], ['label' => __('crm.manual.title')]]"
>
    <form method="POST" action="{{ route('leads.store') }}" class="flex w-full max-w-xl flex-col gap-6" data-lead="quick-add">
        @csrf

        <x-ui.card :description="__('crm.manual.intro')">
            <div class="flex flex-col gap-4">
                <x-ui.input name="name" :label="__('crm.manual.name')" required maxlength="255" autocomplete="off" dir="auto" />
                <x-ui.input type="tel" name="phone" :label="__('crm.manual.phone')" :hint="__('crm.manual.phone_hint')" inputmode="tel" maxlength="50" autocomplete="off" />
                <x-ui.input type="email" name="email" :label="__('crm.manual.email')" inputmode="email" maxlength="255" autocomplete="off" />

                @if ($services !== [])
                    <x-ui.select name="service" :label="__('crm.manual.service')" :options="['' => __('crm.manual.no_service')] + $services" />
                @endif

                <x-ui.select
                    name="source"
                    :label="__('crm.details.source')"
                    :options="\App\Modules\Crm\Enums\LeadSource::options()"
                    :value="\App\Modules\Crm\Enums\LeadSource::Manual"
                />

                <x-ui.select
                    name="status"
                    :label="__('crm.manual.status')"
                    :options="collect($statuses)->mapWithKeys(static fn ($status): array => [$status->value => $status->label()])->all()"
                    :value="\App\Modules\Crm\Enums\LeadStatus::New"
                />

                <x-ui.textarea
                    name="note"
                    :label="__('crm.manual.note')"
                    :hint="__('crm.notes.private_hint')"
                    rows="3"
                    maxlength="{{ \App\Modules\Crm\Models\CrmNote::BODY_MAX_LENGTH }}"
                    dir="auto"
                />
            </div>
        </x-ui.card>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-ui.button variant="secondary" :href="route('leads.index')">{{ __('crm.manual.cancel') }}</x-ui.button>
            <x-ui.button type="submit" icon="plus">{{ __('crm.manual.save') }}</x-ui.button>
        </div>
    </form>
</x-layouts::app>
