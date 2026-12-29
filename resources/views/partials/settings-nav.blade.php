{{-- Links between the settings pages. --}}
@php
    $pages = [
        ['route' => 'settings.account', 'label' => __('settings.account.title')],
        ['route' => 'settings.security', 'label' => __('settings.security.title')],
        ['route' => 'settings.notifications', 'label' => __('notifications.settings.title')],
        ['route' => 'settings.storage', 'label' => __('settings.storage.title')],
        ['route' => 'settings.data', 'label' => __('data.title')],
    ];
@endphp

<nav aria-label="{{ __('nav.settings') }}" class="flex gap-1 shadow-[inset_0_-1px_0_var(--color-stone-200)]">
    @foreach ($pages as $page)
        @php($isCurrent = request()->routeIs($page['route']))
        <a
            href="{{ route($page['route']) }}"
            @if ($isCurrent) aria-current="page" @endif
            @class([
                'border-b-2 px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600',
                'border-brand-600 text-brand-700' => $isCurrent,
                'border-transparent text-stone-600 hover:border-stone-300 hover:text-stone-900' => ! $isCurrent,
            ])
        >{{ $page['label'] }}</a>
    @endforeach
</nav>
