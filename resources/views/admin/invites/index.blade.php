{{--
    Beta invite codes (P2-16), newest first: the code, uses taken of the uses allowed, the last
    day, the note (or the waitlist entry it was made for) and who created it. $mode is the
    sign-up mode (config beta.mode), so staff know whether codes are asked for at all.
--}}
<x-layouts::admin :title="__('nav.admin.invites')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.invites.create')" icon="plus">{{ __('beta.invites.new') }}</x-ui.button>
    </x-slot:actions>

    <p class="rounded-lg border border-stone-200 bg-white px-4 py-3 text-sm text-stone-600">{{ __('beta.modes.'.$mode->value) }}</p>

    @if ($invites->isEmpty())
        <x-ui.empty-state icon="envelope" :title="__('beta.invites.empty')" :description="__('beta.invites.empty_body')" />
    @else
        <x-ui.table :caption="__('nav.admin.invites')">
            <x-slot:head>
                <x-ui.table.th>{{ __('beta.invites.code') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('beta.invites.uses') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('beta.invites.expires') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('beta.invites.note') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('beta.invites.created') }}</x-ui.table.th>
                <x-ui.table.th><span class="sr-only">{{ __('beta.invites.actions') }}</span></x-ui.table.th>
            </x-slot:head>

            @foreach ($invites as $invite)
                <tr>
                    <x-ui.table.td class="font-mono font-medium whitespace-nowrap text-stone-900" dir="ltr">{{ $invite->code }}</x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">
                        <span>{{ __('beta.invites.used_of', ['used' => $format->number($invite->used_count), 'max' => $format->number($invite->max_uses)]) }}</span>
                        @if ($invite->isExhausted())
                            <x-ui.badge color="stone" class="ms-1">{{ __('beta.invites.used_up') }}</x-ui.badge>
                        @endif
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">
                        @if ($invite->expires_at === null)
                            <span class="text-stone-500">{{ __('beta.invites.no_end') }}</span>
                        @else
                            <time datetime="{{ $invite->expires_at->toIso8601String() }}">{{ $format->date($invite->expires_at) }}</time>
                            @if ($invite->isExpired())
                                <x-ui.badge color="red" class="ms-1">{{ __('beta.invites.expired') }}</x-ui.badge>
                            @endif
                        @endif
                    </x-ui.table.td>
                    <x-ui.table.td>
                        @if ($invite->waitlistEntry !== null)
                            <span class="flex flex-col">
                                <span>{{ __('beta.invites.from_waitlist') }}</span>
                                <span dir="ltr" class="text-start text-xs text-stone-500">{{ $invite->waitlistEntry->email }}</span>
                            </span>
                        @elseif (filled($invite->note))
                            <span dir="auto">{{ $invite->note }}</span>
                        @else
                            <span class="text-stone-400">—</span>
                        @endif
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">
                        <span class="flex flex-col">
                            <span>{{ $format->date($invite->created_at ?? now()) }}</span>
                            @if ($invite->creator)
                                <span class="text-xs text-stone-500"><bdi>{{ $invite->creator->name }}</bdi></span>
                            @endif
                        </span>
                    </x-ui.table.td>
                    <x-ui.table.td class="text-end">
                        <a href="{{ route('admin.invites.edit', $invite) }}" class="font-medium text-brand-700 hover:underline">
                            {{ __('beta.invites.edit') }}<span class="sr-only"> {{ $invite->code }}</span>
                        </a>
                    </x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>

        {{ $invites->links() }}
    @endif
</x-layouts::admin>
