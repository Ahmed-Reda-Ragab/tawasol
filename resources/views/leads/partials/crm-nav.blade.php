{{--
    The CRM's own tabs: leads, contacts (P3-03), the spam folder with how many submissions wait there
    (P3-08), and tags. $spamCount comes from the Crm module's view composer
    (CrmServiceProvider).
--}}
@php
    $spam = $spamCount ?? 0;
    $pages = [
        ['route' => 'leads.index', 'active' => ['leads.*'], 'label' => __('crm.nav.leads'), 'badge' => null],
        ['route' => 'contacts.index', 'active' => ['contacts.*'], 'label' => __('crm.nav.contacts'), 'badge' => null],
        ['route' => 'spam.index', 'active' => ['spam.*'], 'label' => __('crm.nav.spam'), 'badge' => $spam > 0 ? ($spam > 99 ? '99+' : (string) $spam) : null],
        ['route' => 'tags.index', 'active' => ['tags.*'], 'label' => __('crm.nav.tags'), 'badge' => null],
    ];
@endphp

<nav aria-label="{{ __('crm.nav.label') }}" class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0" data-crm-nav>
    <div class="flex min-w-max gap-1 shadow-[inset_0_-1px_0_var(--color-stone-200)]">
        @foreach ($pages as $page)
            @php($isCurrent = request()->routeIs($page['active']))
            <a
                href="{{ route($page['route']) }}"
                @if ($isCurrent) aria-current="page" @endif
                @class([
                    'inline-flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600',
                    'border-brand-600 text-brand-700' => $isCurrent,
                    'border-transparent text-stone-600 hover:border-stone-300 hover:text-stone-900' => ! $isCurrent,
                ])
            >
                {{ $page['label'] }}
                @if ($page['badge'] !== null)
                    <span class="rounded-full bg-amber-100 px-1.5 text-xs font-semibold text-amber-800" data-crm-nav-badge="{{ $page['route'] }}">
                        <span aria-hidden="true">{{ $page['badge'] }}</span>
                        <span class="sr-only">{{ __('crm.nav.waiting', ['count' => $spam]) }}</span>
                    </span>
                @endif
            </a>
        @endforeach
    </div>
</nav>
