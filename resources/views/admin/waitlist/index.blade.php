{{--
    The beta waitlist (P2-16): people still waiting by default, oldest first. Inviting an
    entry emails a single-use signed sign-up link; inviting again sends a fresh link and
    withdraws the old code if it was never used. Names and professions get dir="auto";
    emails are isolated left to right.
--}}
<x-layouts::admin :title="__('nav.admin.waitlist')">
    <p class="rounded-lg border border-stone-200 bg-white px-4 py-3 text-sm text-stone-600">{{ __('beta.modes.'.$mode->value) }}</p>

    <nav aria-label="{{ __('beta.waitlist.filter') }}" class="flex flex-wrap gap-2">
        @foreach ([...array_keys($statuses), \App\Modules\Platform\Http\Controllers\Admin\WaitlistController::ALL] as $key)
            @php($isCurrent = $filter === $key)
            <a
                href="{{ route('admin.waitlist.index', ['status' => $key]) }}"
                @if ($isCurrent) aria-current="page" @endif
                @class([
                    'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-600',
                    'border-brand-600 bg-brand-50 text-brand-700' => $isCurrent,
                    'border-stone-300 bg-white text-stone-700 hover:bg-stone-50' => ! $isCurrent,
                ])
            >
                {{ $statuses[$key] ?? __('beta.waitlist.all') }}
                <span class="rounded-full bg-stone-100 px-1.5 text-xs text-stone-600">{{ $format->number($counts[$key] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>

    @if ($entries->isEmpty())
        <x-ui.empty-state icon="clock" :title="__('beta.waitlist.empty')" />
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($entries as $entry)
                <li class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <x-ui.badge :color="$entry->status->color()">{{ $entry->status->label() }}</x-ui.badge>
                        <span class="font-semibold text-stone-900" dir="auto">{{ $entry->name }}</span>
                        <span class="text-stone-500" dir="ltr">{{ $entry->email }}</span>
                        <time class="ms-auto text-stone-500" datetime="{{ $entry->created_at?->toIso8601String() }}" title="{{ $format->dateTime($entry->created_at ?? now()) }}">{{ $format->relative($entry->created_at ?? now()) }}</time>
                    </div>

                    <dl class="flex flex-wrap gap-x-6 gap-y-1 text-xs text-stone-500">
                        <div class="flex gap-1">
                            <dt>{{ __('beta.waitlist.profession') }}</dt>
                            <dd dir="auto" class="text-stone-700">{{ $entry->profession }}</dd>
                        </div>
                        <div class="flex gap-1">
                            <dt>{{ __('beta.waitlist.language') }}</dt>
                            <dd>{{ \App\Enums\Locale::tryFrom($entry->locale)?->nativeName() ?? $entry->locale }}</dd>
                        </div>
                        @if ($entry->approver)
                            <div class="flex gap-1">
                                <dt>{{ __('beta.waitlist.invited_by') }}</dt>
                                <dd><bdi>{{ $entry->approver->name }}</bdi></dd>
                            </div>
                        @endif
                        @if ($entry->approved_at)
                            <div class="flex gap-1">
                                <dt>{{ __('beta.waitlist.invited_at') }}</dt>
                                <dd><time datetime="{{ $entry->approved_at->toIso8601String() }}">{{ $format->dateTime($entry->approved_at) }}</time></dd>
                            </div>
                        @endif
                        @if ($entry->invite)
                            <div class="flex gap-1">
                                <dt>{{ __('beta.waitlist.invite_code') }}</dt>
                                <dd class="font-mono" dir="ltr">{{ $entry->invite->code }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-3">
                        @if ($entry->invite?->isExhausted())
                            <span class="text-sm text-stone-500">{{ __('beta.waitlist.signed_up') }}</span>
                        @else
                            <form method="POST" action="{{ route('admin.waitlist.invitation.store', $entry) }}">
                                @csrf
                                @if ($entry->status === \App\Modules\Platform\Enums\WaitlistStatus::Waiting)
                                    <x-ui.button type="submit" icon="envelope">{{ __('beta.waitlist.approve') }}<span class="sr-only"> {{ $entry->email }}</span></x-ui.button>
                                @else
                                    <x-ui.button type="submit" variant="secondary" icon="envelope">{{ __('beta.waitlist.resend') }}<span class="sr-only"> {{ $entry->email }}</span></x-ui.button>
                                @endif
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $entries->links() }}
    @endif
</x-layouts::admin>
