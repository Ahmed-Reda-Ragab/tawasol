{{--
    A contact search box (P3-03): name, email or phone, sent as ?q= by GET.
    $action: where it goes · $search: the current search · $id: the input's id
    $hidden: extra query values to keep (name => value)
--}}
<form method="GET" action="{{ $action }}" role="search" class="flex items-end gap-2" data-contacts="search">
    @foreach ($hidden ?? [] as $hiddenName => $hiddenValue)
        <input type="hidden" name="{{ $hiddenName }}" value="{{ $hiddenValue }}">
    @endforeach

    <div class="min-w-0 flex-1">
        <label for="{{ $id }}" class="sr-only">{{ __('crm.contacts.search') }}</label>
        <div class="relative">
            <x-ui.icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-stone-400" />
            <input
                type="search"
                name="q"
                id="{{ $id }}"
                value="{{ $search }}"
                maxlength="{{ \App\Modules\Crm\Services\ContactSearch::MAX_LENGTH }}"
                placeholder="{{ __('crm.contacts.search_placeholder') }}"
                dir="auto"
                class="block w-full rounded-lg border border-stone-300 bg-white py-2 ps-9 pe-3 text-sm text-stone-900 shadow-xs placeholder:text-stone-400 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25"
            >
        </div>
    </div>

    <x-ui.button type="submit" variant="secondary">{{ __('crm.contacts.search_submit') }}</x-ui.button>
</form>
