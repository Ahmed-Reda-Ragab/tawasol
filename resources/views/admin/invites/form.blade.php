{{--
    Create (no $invite->exists) or change a beta invite code (P2-16). The code is chosen only
    on creation and may be left empty to get a made-up one. Changing an invite shows its
    history from the audit log and the withdraw button, confirmed in a dialog.
--}}
@php
    $editing = $invite->exists;
    $title = $editing ? __('beta.invites.edit_title', ['code' => $invite->code]) : __('beta.invites.create_title');
@endphp

<x-layouts::admin :title="$title" :breadcrumbs="[['label' => __('nav.admin.invites'), 'url' => route('admin.invites.index')], ['label' => $title]]">
    <form method="POST" action="{{ $editing ? route('admin.invites.update', $invite) : route('admin.invites.store') }}" class="flex flex-col gap-6">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <x-ui.card :title="$editing ? $invite->code : __('beta.invites.details')" :description="$editing ? __('beta.invites.used_of', ['used' => $invite->used_count, 'max' => $invite->max_uses]) : __('beta.invites.details_intro')">
            <div class="grid gap-5 sm:grid-cols-2">
                @unless ($editing)
                    <x-ui.input name="code" :label="__('beta.invites.code')" :hint="__('beta.invites.code_hint')" autocomplete="off" autocapitalize="characters" spellcheck="false" dir="ltr" maxlength="32" class="font-mono" />
                @endunless
                <x-ui.input name="max_uses" type="number" :label="__('beta.invites.max_uses')" :value="$invite->max_uses" :hint="__('beta.invites.max_uses_hint')" min="{{ max(1, $invite->used_count) }}" max="{{ \App\Modules\Platform\Http\Requests\SaveBetaInviteRequest::MAX_USES }}" required inputmode="numeric" dir="ltr" class="max-w-40" />
                <x-ui.input name="expires_on" type="date" :label="__('beta.invites.expires_on')" :value="$invite->expires_at?->format('Y-m-d')" :hint="__('beta.invites.expires_hint')" min="{{ now()->format('Y-m-d') }}" dir="ltr" class="max-w-52" />
                <div class="sm:col-span-2">
                    <x-ui.input name="note" :label="__('beta.invites.note')" :value="$invite->note" :hint="__('beta.invites.note_hint')" maxlength="255" dir="auto" />
                </div>
            </div>

            <x-slot:footer>
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button type="submit">{{ $editing ? __('beta.invites.save') : __('beta.invites.create') }}</x-ui.button>
                    <x-ui.button :href="route('admin.invites.index')" variant="ghost">{{ __('beta.invites.back') }}</x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.card>
    </form>

    @if ($editing)
        <x-ui.card :title="__('beta.invites.withdraw_title')" :description="__('beta.invites.withdraw_intro')">
            <x-ui.button variant="danger" icon="trash" x-data x-on:click="$dispatch('open-modal', 'withdraw-invite')">{{ __('beta.invites.withdraw') }}</x-ui.button>
        </x-ui.card>

        <x-ui.modal name="withdraw-invite" :title="__('beta.invites.withdraw_title')">
            <p>{{ __('beta.invites.withdraw_confirm', ['code' => $invite->code]) }}</p>

            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'withdraw-invite')">{{ __('beta.invites.keep') }}</x-ui.button>
                <x-ui.button variant="danger" type="submit" form="withdraw-invite-form">{{ __('beta.invites.withdraw') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        <form id="withdraw-invite-form" method="POST" action="{{ route('admin.invites.destroy', $invite) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <x-ui.card :title="__('admin.audit.title')">
            @if ($history->isEmpty())
                <p class="text-sm text-stone-500">{{ __('admin.audit.empty') }}</p>
            @else
                <ol class="-my-3 divide-y divide-stone-100">
                    @foreach ($history as $entry)
                        <li class="flex flex-wrap items-center gap-x-2 gap-y-1 py-3 text-sm">
                            <span class="font-medium text-stone-900">{{ __('admin.audit.actions.'.str_replace('.', '_', $entry->action)) }}</span>
                            <span class="text-stone-500">{{ __('admin.audit.by', ['name' => $entry->actor->name ?? __('admin.audit.former_staff')]) }}</span>
                            <time class="text-stone-500" datetime="{{ $entry->created_at->toIso8601String() }}">{{ $format->dateTime($entry->created_at) }}</time>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-ui.card>
    @endif
</x-layouts::admin>
