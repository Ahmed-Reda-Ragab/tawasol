{{--
    A lead's priority (S24), shown only when it is not normal, so the badge stands out.
    $lead: Lead
--}}
@if ($lead->priority !== \App\Modules\Crm\Enums\LeadPriority::Normal)
    <div class="flex" data-lead-priority="{{ $lead->priority->value }}">
        <x-ui.badge :color="$lead->priority->color()">{{ __('crm.details.priority') }}: {{ $lead->priority->label() }}</x-ui.badge>
    </div>
@endif
