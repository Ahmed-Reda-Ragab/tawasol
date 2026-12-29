{{--
    A lead's or a contact's timeline (plan §6.4), newest first: received, status
    changes with the won value or lost reason, and notes (P3-04) with their author
    and time. The author of a note may edit it in place (a <details> disclosure,
    so it works from the keyboard and without JavaScript) or delete it after a
    confirmation. Note text is the owner's own and gets dir="auto".

    $activities: CrmActivity models with actor, note (and lead on the contact page)
    loaded · $formType: the lead's FormType, or null · $format: LocalizedFormatter
    · $showLead: link each entry about a lead to it (the contact page).
--}}
@php
    $member = auth()->user();
    $showLead ??= false;
@endphp

<div x-data="{ deleteUrl: '' }">
    <ol class="flex flex-col gap-4" data-lead="timeline">
        @foreach ($activities as $activity)
            @php
                $note = $activity->type === \App\Modules\Crm\Enums\ActivityType::NoteAdded ? $activity->note : null;
                $detail = $activity->detail($format);
                $ownNote = $note !== null && $member !== null && $note->isWrittenBy($member);
            @endphp

            @continue($activity->type === \App\Modules\Crm\Enums\ActivityType::NoteAdded && $note === null)

            <li class="flex gap-3" @if ($note !== null) data-note="{{ $note->id }}" @endif>
                <span @class([
                    'mt-1.5 size-2 shrink-0 rounded-full',
                    'bg-brand-400' => $note !== null,
                    'bg-stone-300' => $note === null,
                ]) aria-hidden="true"></span>

                <div class="flex min-w-0 flex-1 flex-col gap-1">
                    <p class="text-sm text-stone-800">{{ $activity->summary($formType ?? $activity->lead?->form_type) }}</p>

                    @if ($detail !== null)
                        <p class="text-sm text-stone-600" dir="auto">{{ $detail }}</p>
                    @endif

                    @if ($note !== null)
                        <div class="rounded-lg border border-stone-200 bg-stone-50 px-3 py-2 text-sm whitespace-pre-line break-words text-stone-900" dir="auto">{{ $note->body }}</div>
                    @endif

                    <p class="flex flex-wrap items-center gap-x-2 text-xs text-stone-500">
                        <time datetime="{{ $activity->occurred_at->toIso8601String() }}" title="{{ $format->dateTime($activity->occurred_at) }}">{{ $format->relative($activity->occurred_at) }}</time>
                        @if ($note?->wasEdited())
                            <span>· {{ __('crm.notes.edited') }}</span>
                        @endif
                        @if ($showLead && $activity->lead !== null)
                            <span>·</span>
                            <a href="{{ route('leads.show', $activity->lead) }}" class="font-medium text-brand-700 hover:underline">{{ __('crm.contacts.open_lead', ['date' => $format->date($activity->lead->created_at ?? now())]) }}</a>
                        @endif
                    </p>

                    @if ($ownNote)
                        @php($bag = $errors->getBag('note-'.$note->id))

                        <details class="group" @if ($bag->any()) open @endif>
                            <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded text-xs font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                                <x-ui.icon name="pencil-square" class="size-4" />
                                {{ __('crm.notes.edit') }}
                            </summary>

                            <div class="mt-2 flex flex-col gap-2">
                                <form method="POST" action="{{ route('notes.update', $note) }}" class="flex flex-col gap-2">
                                    @csrf
                                    @method('PUT')

                                    <label for="note-{{ $note->id }}-body" class="sr-only">{{ __('crm.notes.body') }}</label>
                                    <textarea
                                        name="body"
                                        id="note-{{ $note->id }}-body"
                                        rows="3"
                                        required
                                        maxlength="{{ \App\Modules\Crm\Models\CrmNote::BODY_MAX_LENGTH }}"
                                        dir="auto"
                                        @if ($bag->has('body')) aria-invalid="true" aria-describedby="note-{{ $note->id }}-body-error" @endif
                                        @class([
                                            'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-stone-900 shadow-xs focus:outline-2',
                                            'border-stone-300 focus:border-brand-500 focus:outline-brand-500/25' => ! $bag->has('body'),
                                            'border-red-400 focus:border-red-500 focus:outline-red-500/25' => $bag->has('body'),
                                        ])
                                    >{{ $note->body }}</textarea>
                                    <x-ui.error for="body" :id="'note-'.$note->id.'-body-error'" :bag="'note-'.$note->id" />

                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button type="submit" size="sm">{{ __('crm.notes.save') }}</x-ui.button>
                                    </div>
                                </form>

                                <form method="POST" action="{{ route('notes.destroy', $note) }}">
                                    @csrf
                                    @method('DELETE')

                                    <x-ui.button
                                        type="submit"
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        class="text-red-700"
                                        x-on:click.prevent="deleteUrl = $el.form.action; $dispatch('open-modal', 'delete-note')"
                                    >
                                        {{ __('crm.notes.delete') }}
                                    </x-ui.button>
                                </form>
                            </div>
                        </details>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>

    <x-ui.modal name="delete-note" :title="__('crm.notes.delete_title')" max-width="sm">
        <p>{{ __('crm.notes.delete_body') }}</p>

        <form method="POST" x-bind:action="deleteUrl" id="delete-note-form">
            @csrf
            @method('DELETE')
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-note')">{{ __('crm.notes.keep') }}</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="delete-note-form">{{ __('crm.notes.delete') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
