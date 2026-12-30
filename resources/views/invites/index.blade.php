{{--
    "Invite a colleague" (ColleagueInviteController). $link, $results (joined, published,
    rewards_this_year), $keptDays, $rewardDays, $maxRewards, $signUpIsOpen.
--}}
@php
    $format = \App\Support\Localization\LocalizedFormatter::current();
    $message = __('invites.message', ['days' => $format->number($rewardDays), 'link' => $link]);
@endphp

<x-layouts::app help="plans-billing" :title="__('invites.title')">
    <p class="max-w-2xl text-sm text-stone-600">{{ __('invites.intro', ['days' => $format->number($rewardDays)]) }}</p>

    @unless ($signUpIsOpen)
        <p class="max-w-2xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" data-invites="closed">{{ __('invites.closed') }}</p>
    @endunless

    <x-ui.card :title="__('invites.link')">
        <div class="flex flex-col gap-4" x-data="shareKit({ failed: {{ \Illuminate\Support\Js::from(__('invites.copy_failed')) }} })">
            <input
                type="url"
                value="{{ $link }}"
                readonly
                dir="ltr"
                aria-label="{{ __('invites.link') }}"
                x-on:focus="$el.select()"
                class="block w-full min-w-0 rounded-lg border border-stone-300 bg-stone-50 px-3 py-2 text-sm text-stone-900 shadow-xs focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25"
            >
            <div class="flex flex-wrap gap-2">
                <x-ui.button icon="chat" :href="'https://wa.me/?'.http_build_query(['text' => $message], '', '&', PHP_QUERY_RFC3986)" target="_blank" rel="noopener">{{ __('invites.whatsapp') }}</x-ui.button>
                <x-ui.button
                    variant="secondary"
                    icon="document-duplicate"
                    x-cloak
                    x-on:click="copy({{ \Illuminate\Support\Js::from($link) }}, {{ \Illuminate\Support\Js::from(__('invites.copied')) }})"
                >{{ __('invites.copy') }}</x-ui.button>
            </div>
            <p role="status" class="text-sm text-stone-600" x-text="toast"></p>
        </div>
    </x-ui.card>

    <x-ui.card :title="__('invites.results.title')">
        <dl class="grid gap-4 text-sm sm:grid-cols-3">
            <div class="flex flex-col gap-1">
                <dt class="text-stone-600">{{ __('invites.results.joined') }}</dt>
                <dd class="text-2xl font-semibold text-stone-900 tabular-nums">{{ $format->number($results['joined']) }}</dd>
            </div>
            <div class="flex flex-col gap-1">
                <dt class="text-stone-600">{{ __('invites.results.published') }}</dt>
                <dd class="text-2xl font-semibold text-stone-900 tabular-nums">{{ $format->number($results['published']) }}</dd>
            </div>
            <div class="flex flex-col gap-1">
                <dt class="text-stone-600">{{ __('invites.results.rewards') }}</dt>
                <dd class="text-2xl font-semibold text-stone-900 tabular-nums">{{ __('invites.results.rewards_of', ['count' => $format->number($results['rewards_this_year']), 'max' => $format->number($maxRewards)]) }}</dd>
            </div>
        </dl>
        @if ($keptDays > 0)
            <p class="mt-4 border-t border-stone-100 pt-4 text-sm text-stone-800" data-invites="kept">{{ __('invites.kept', ['days' => $format->number($keptDays)]) }}</p>
        @endif
    </x-ui.card>

    <x-ui.card :title="__('invites.rules.title')">
        <ul class="flex list-disc flex-col gap-2 ps-5 text-sm text-stone-700">
            <li>{{ __('invites.rules.publish') }}</li>
            <li>{{ __('invites.rules.limit', ['max' => $format->number($maxRewards)]) }}</li>
            <li>{{ __('invites.rules.kept') }}</li>
            <li>{{ __('invites.rules.privacy') }}</li>
        </ul>
    </x-ui.card>
</x-layouts::app>
