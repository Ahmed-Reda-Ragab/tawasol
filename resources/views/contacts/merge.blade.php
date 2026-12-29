{{--
    Merging a duplicate into this contact (P3-03). First pick the duplicate: the
    likely ones (same email, phone or name) or a search. Then the preview: both
    contacts side by side and what moves; confirming merges it. This contact stays,
    the duplicate is deleted.
--}}
@php
    $name = $contact->displayName();
    $detailRows = static fn (\App\Modules\Crm\Models\Contact $person): array => [
        ['label' => __('crm.show.name'), 'value' => $person->name, 'ltr' => false],
        ['label' => __('crm.show.email_address'), 'value' => $person->email, 'ltr' => true],
        ['label' => __('crm.show.phone'), 'value' => $person->phone ?? $person->phone_e164, 'ltr' => true],
        ['label' => __('crm.contacts.edit.company'), 'value' => $person->company, 'ltr' => false],
        ['label' => __('crm.contacts.edit.lifecycle_stage'), 'value' => $person->lifecycle_stage->label(), 'ltr' => false],
    ];
@endphp

<x-layouts::app help="crm"
    :title="__('crm.merge.title')"
    :breadcrumbs="[['label' => __('crm.contacts.title'), 'url' => route('contacts.index')], ['label' => $name, 'url' => route('contacts.show', $contact)], ['label' => __('crm.merge.title')]]"
>
    <p class="max-w-2xl text-sm text-stone-600">{{ __('crm.merge.intro', ['name' => $name]) }}</p>

    <x-ui.error for="duplicate" />

    @if ($duplicate === null)
        <x-ui.card :title="__('crm.merge.pick_title')">
            <div class="flex flex-col gap-4">
                @include('contacts.partials.search', ['action' => route('contacts.merge.create', $contact), 'search' => $search, 'id' => 'merge-search'])

                @if ($candidates->isEmpty())
                    <p class="text-sm text-stone-500" data-merge="no-candidates">{{ $search === null ? __('crm.merge.no_suggestions') : __('crm.merge.no_match') }}</p>
                @else
                    @if ($search === null)
                        <p class="text-sm font-medium text-stone-700">{{ __('crm.merge.suggestions') }}</p>
                    @endif
                    <ul class="flex flex-col divide-y divide-stone-100" data-merge="candidates">
                        @foreach ($candidates as $candidate)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="flex min-w-0 flex-col gap-0.5 text-sm">
                                    <span class="truncate font-medium text-stone-900" dir="auto">{{ $candidate->displayName() }}</span>
                                    <span class="flex flex-wrap gap-x-3 text-stone-500">
                                        @if ($candidate->email !== null)
                                            <bdi dir="ltr" class="truncate">{{ $candidate->email }}</bdi>
                                        @endif
                                        @if ($candidate->phone !== null || $candidate->phone_e164 !== null)
                                            <bdi dir="ltr">{{ $candidate->phone ?? $candidate->phone_e164 }}</bdi>
                                        @endif
                                        <span>{{ trans_choice('crm.contacts.lead_count', $candidate->leads_count, ['count' => $format->number($candidate->leads_count)]) }}</span>
                                    </span>
                                </div>
                                <x-ui.button :href="route('contacts.merge.create', ['contact' => $contact, 'duplicate' => $candidate->id])" variant="secondary" size="sm">{{ __('crm.merge.preview') }}</x-ui.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-ui.card>
    @else
        <div class="grid gap-6 md:grid-cols-2" data-merge="preview">
            @foreach ([['contact' => $contact, 'title' => __('crm.merge.kept'), 'hint' => __('crm.merge.kept_hint')], ['contact' => $duplicate, 'title' => __('crm.merge.removed'), 'hint' => __('crm.merge.removed_hint')]] as $side)
                <x-ui.card :title="$side['title']" :description="$side['hint']">
                    <dl class="flex flex-col gap-3 text-sm">
                        @foreach ($detailRows($side['contact']) as $row)
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-stone-500">{{ $row['label'] }}</dt>
                                <dd class="break-words text-stone-900">
                                    @if ($row['value'] === null || $row['value'] === '')
                                        <span class="text-stone-400">{{ __('crm.show.not_given') }}</span>
                                    @elseif ($row['ltr'])
                                        <bdi dir="ltr" class="break-all">{{ $row['value'] }}</bdi>
                                    @else
                                        <span dir="auto">{{ $row['value'] }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.card :title="__('crm.merge.moves_title')">
            <ul class="flex list-disc flex-col gap-1 ps-5 text-sm text-stone-800" data-merge="moves">
                @foreach (['leads', 'notes', 'submissions', 'activities', 'tags'] as $kind)
                    <li data-merge-count="{{ $kind }}">{{ trans_choice('crm.merge.moves.'.$kind, $preview[$kind], ['count' => $format->number($preview[$kind])]) }}</li>
                @endforeach
                @if ($preview['details'] !== [])
                    <li data-merge-count="details">{{ __('crm.merge.fills', ['details' => implode(__('crm.merge.separator'), array_map(static fn (string $detail): string => __('crm.merge.details.'.$detail), $preview['details']))]) }}</li>
                @endif
            </ul>

            <p class="mt-4 flex items-start gap-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                <x-ui.icon name="warning" class="mt-0.5 size-4 shrink-0" />
                {{ __('crm.merge.warning', ['name' => $duplicate->displayName()]) }}
            </p>

            <x-slot:footer>
                <x-ui.button :href="route('contacts.merge.create', $contact)" variant="secondary">{{ __('crm.merge.pick_another') }}</x-ui.button>
                <form method="POST" action="{{ route('contacts.merge.store', $contact) }}">
                    @csrf
                    <input type="hidden" name="duplicate" value="{{ $duplicate->id }}">
                    <x-ui.button type="submit" variant="danger">{{ __('crm.merge.confirm') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.card>
    @endif
</x-layouts::app>
