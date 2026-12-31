{{--
    One lead on the pipeline board (P3-02). The card drags to another column, and
    its "Move to" form does the same from the keyboard, on touch screens or
    without JavaScript (a plain PATCH that comes back to the board).

    $lead: Lead with contact and tags · $statuses · $websiteNames · $format
--}}
@php
    $name = $lead->contact->displayName();
    $preview = $lead->messagePreview(90);
    $websiteName = $lead->website_id !== null ? ($websiteNames[$lead->website_id] ?? __('crm.removed_website')) : null;
    $value = $lead->formattedValue($format);
@endphp

<li
    draggable="true"
    data-lead-card
    data-lead-id="{{ $lead->id }}"
    data-status="{{ $lead->status->value }}"
    data-name="{{ $name }}"
    data-update-url="{{ route('leads.update', $lead) }}"
    x-on:dragstart="dragStart($event)"
    x-on:dragend="dragEnd()"
    x-bind:class="{ 'opacity-50': draggingId === @js($lead->id) }"
    class="flex cursor-grab flex-col gap-2 rounded-lg border border-stone-200 bg-white p-3 shadow-xs active:cursor-grabbing"
>
    <div class="flex items-start justify-between gap-2">
        <a href="{{ route('leads.show', $lead) }}" draggable="false" class="min-w-0 truncate text-sm font-medium text-stone-900 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" dir="auto">{{ $name }}</a>
        <time class="shrink-0 text-xs text-stone-500" datetime="{{ $lead->created_at?->toIso8601String() }}" title="{{ $format->dateTime($lead->created_at ?? now()) }}">{{ $format->relative($lead->created_at ?? now()) }}</time>
    </div>

    @if ($preview !== null)
        <p class="line-clamp-2 text-sm text-stone-600" dir="auto">{{ $preview }}</p>
    @endif

    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-stone-500">
        @if ($lead->form_type !== null)
            <x-ui.badge :color="$lead->form_type->color()">{{ $lead->form_type->label() }}</x-ui.badge>
        @endif
        @if ($websiteName !== null)
            <span class="min-w-0 truncate" dir="auto">{{ $websiteName }}</span>
        @endif
    </div>

    @include('leads.partials.tag-badges', ['tags' => $lead->tagsWithContact()])

    @include('leads.partials.priority-badge', ['lead' => $lead])

    <p class="text-sm font-medium text-emerald-700" data-lead-value @if ($value === null) hidden @endif>{{ $value }}</p>

    <form
        method="POST"
        action="{{ route('leads.update', $lead) }}"
        class="flex items-end gap-2"
        x-on:submit.prevent="submitMove($event.target)"
    >
        @csrf
        @method('PATCH')

        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <label for="move-{{ $lead->id }}" class="text-xs text-stone-500">
                {{ __('crm.board.move_to') }}<span class="sr-only">: {{ $name }}</span>
            </label>
            <select
                name="status"
                id="move-{{ $lead->id }}"
                class="block w-full rounded-lg border border-stone-300 bg-white px-2 py-1.5 text-sm text-stone-900 shadow-xs focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25"
            >
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}" @selected($option === $lead->status)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>

        <x-ui.button type="submit" size="sm" variant="secondary">{{ __('crm.board.move') }}</x-ui.button>
    </form>
</li>
