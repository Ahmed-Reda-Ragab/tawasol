{{-- Links between the profile pages: the basics, then each list (P2-02). It scrolls sideways on small screens. --}}
@php
    $pages = [
        ['route' => 'profile.edit', 'active' => 'profile.edit', 'label' => __('profile.nav.basics')],
        ...array_map(static fn (\App\Modules\Profile\Enums\ProfileCollection $collection): array => [
            'route' => $collection->route('index'),
            'active' => "profile.{$collection->value}.*",
            'label' => $collection->label(),
        ], \App\Modules\Profile\Enums\ProfileCollection::cases()),
    ];
@endphp

<nav aria-label="{{ __('profile.nav.label') }}" class="-mx-1 overflow-x-auto px-1">
    <div class="flex min-w-max gap-1 shadow-[inset_0_-1px_0_var(--color-stone-200)]">
        @foreach ($pages as $page)
            @php($isCurrent = request()->routeIs($page['active']))
            <a
                href="{{ route($page['route']) }}"
                @if ($isCurrent) aria-current="page" @endif
                @class([
                    'border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600',
                    'border-brand-600 text-brand-700' => $isCurrent,
                    'border-transparent text-stone-600 hover:border-stone-300 hover:text-stone-900' => ! $isCurrent,
                ])
            >{{ $page['label'] }}</a>
        @endforeach
    </div>
</nav>
