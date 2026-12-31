{{--
    A lead's priority and source (S24). The source is worked out when the lead arrives; the
    owner corrects it when they know better, such as a referral.
    $lead: Lead
--}}
<form method="POST" action="{{ route('leads.details.update', $lead) }}" class="flex flex-col items-start gap-4" data-lead="details">
    @csrf
    @method('PUT')
    <div class="w-full">
        <x-ui.select name="priority" :label="__('crm.details.priority')" :options="\App\Modules\Crm\Enums\LeadPriority::options()" :value="$lead->priority" />
    </div>
    <div class="w-full">
        <x-ui.select name="source" :label="__('crm.details.source')" :hint="__('crm.details.source_hint')" :options="\App\Modules\Crm\Enums\LeadSource::options()" :value="$lead->source" />
    </div>
    <x-ui.button type="submit" variant="secondary">{{ __('crm.details.save') }}</x-ui.button>
</form>
