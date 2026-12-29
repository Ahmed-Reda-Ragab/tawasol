{{--
    When to follow up a lead (P3-05), in the leads list: red once the time has passed.
    $lead: Lead · $format: LocalizedFormatter
--}}
@if ($lead->next_follow_up_at !== null)
    <p @class([
        'flex items-center gap-1 text-xs font-medium',
        'text-red-700' => $lead->followUpIsOverdue(),
        'text-stone-600' => ! $lead->followUpIsOverdue(),
    ]) data-lead-follow-up="{{ $lead->followUpIsOverdue() ? 'overdue' : 'planned' }}">
        <x-ui.icon :name="$lead->followUpIsOverdue() ? 'warning' : 'clock'" class="size-4 shrink-0" />
        <time datetime="{{ $lead->next_follow_up_at->toIso8601String() }}">{{ __('crm.follow_up.badge', ['time' => $format->dateTime($lead->next_follow_up_at)]) }}</time>
    </p>
@endif
