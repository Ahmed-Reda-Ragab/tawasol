{{--
    A lead's follow-up (P3-05): when it is, quick picks (tomorrow, in 3 days, next
    week, each at 9:00 in the owner's time zone) and a custom day and time. A closed
    lead (Won, Lost) takes none: closing it clears the follow-up.
    $lead: Lead · $format: LocalizedFormatter · $timezone: the owner's time zone
--}}
<div class="flex flex-col gap-4" data-lead="follow-up">
    @if ($lead->next_follow_up_at !== null)
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p @class([
                'flex items-center gap-2 text-sm font-medium',
                'text-red-700' => $lead->followUpIsOverdue(),
                'text-stone-900' => ! $lead->followUpIsOverdue(),
            ]) data-follow-up="{{ $lead->followUpIsOverdue() ? 'overdue' : 'planned' }}">
                <x-ui.icon :name="$lead->followUpIsOverdue() ? 'warning' : 'clock'" class="size-5 shrink-0" />
                <time datetime="{{ $lead->next_follow_up_at->toIso8601String() }}">{{ $format->dateTime($lead->next_follow_up_at) }}</time>
                @if ($lead->followUpIsOverdue())
                    <span class="sr-only">{{ __('crm.follow_up.overdue') }}</span>
                @endif
            </p>

            <form method="POST" action="{{ route('leads.follow-up.destroy', $lead) }}">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="ghost" size="sm" icon="x">{{ __('crm.follow_up.clear') }}</x-ui.button>
            </form>
        </div>
    @elseif ($lead->status->isClosed())
        <p class="text-sm text-stone-500">{{ __('crm.follow_up.closed') }}</p>
    @else
        <p class="text-sm text-stone-500">{{ __('crm.follow_up.none') }}</p>
    @endif

    @unless ($lead->status->isClosed())
        <form method="POST" action="{{ route('leads.follow-up.update', $lead) }}" class="flex flex-col gap-2">
            @csrf
            @method('PUT')
            <p class="text-sm font-medium text-stone-700" id="follow-up-picks">{{ __('crm.follow_up.quick') }}</p>
            <div role="group" aria-labelledby="follow-up-picks" class="grid grid-cols-3 gap-2">
                @foreach ([\App\Modules\Crm\Enums\FollowUpPick::Tomorrow, \App\Modules\Crm\Enums\FollowUpPick::InThreeDays, \App\Modules\Crm\Enums\FollowUpPick::NextWeek] as $pick)
                    <button
                        type="submit"
                        name="pick"
                        value="{{ $pick->value }}"
                        class="min-h-11 rounded-lg border border-stone-300 bg-white px-2 py-2 text-sm font-medium text-stone-700 shadow-xs hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >{{ $pick->label() }}</button>
                @endforeach
            </div>
            <p class="text-xs text-stone-500">{{ __('crm.follow_up.quick_hint') }}</p>
            <x-ui.error for="pick" />
        </form>

        <form method="POST" action="{{ route('leads.follow-up.update', $lead) }}" class="flex flex-col items-start gap-2">
            @csrf
            @method('PUT')
            <input type="hidden" name="pick" value="{{ \App\Modules\Crm\Enums\FollowUpPick::Custom->value }}">
            <div class="w-full">
                <x-ui.input
                    name="at"
                    type="datetime-local"
                    :label="__('crm.follow_up.custom')"
                    :hint="__('crm.follow_up.timezone', ['timezone' => $timezone])"
                    :value="$lead->next_follow_up_at?->setTimezone($timezone)->format('Y-m-d\TH:i')"
                    required
                    dir="ltr"
                />
            </div>
            <x-ui.button type="submit" variant="secondary">{{ __('crm.follow_up.set') }}</x-ui.button>
        </form>
    @endunless
</div>
