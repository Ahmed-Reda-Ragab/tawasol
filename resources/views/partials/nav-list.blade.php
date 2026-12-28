{{--
    Sidebar navigation list.
    $items:   list of ['route' => name, 'active' => routeIs pattern, 'label' => string, 'icon' => icon name,
              optional 'badge' => short count shown after the label, 'badge_label' => what screen readers hear instead]
    $label:   accessible name of the <nav>
    $variant: 'app' (light sidebar) or 'admin' (dark sidebar)

    An item whose route does not exist yet renders as a disabled "soon" entry,
    so the navigation can be complete before every screen is built.
--}}
@php
    $isDark = ($variant ?? 'app') === 'admin';
@endphp

<nav aria-label="{{ $label }}" class="flex-1 overflow-y-auto px-3 py-4">
    <ul class="flex flex-col gap-1">
        @foreach ($items as $item)
            @php
                $isAvailable = \Illuminate\Support\Facades\Route::has($item['route']);
                $isActive = $isAvailable && request()->routeIs($item['active']);
            @endphp

            <li>
                @if ($isAvailable)
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($isActive) aria-current="page" @endif
                        @class([
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-600',
                            'bg-brand-50 text-brand-700' => $isActive && ! $isDark,
                            'text-stone-700 hover:bg-stone-100 hover:text-stone-900' => ! $isActive && ! $isDark,
                            'bg-white/10 text-white' => $isActive && $isDark,
                            'text-stone-300 hover:bg-white/5 hover:text-white' => ! $isActive && $isDark,
                        ])
                    >
                        <x-ui.icon :name="$item['icon']" class="size-5" />
                        <span>{{ $item['label'] }}</span>
                        @if (filled($item['badge'] ?? null))
                            <span class="ms-auto rounded-full bg-brand-600 px-2 py-0.5 text-xs font-semibold text-white">
                                <span aria-hidden="true">{{ $item['badge'] }}</span>
                                <span class="sr-only">{{ $item['badge_label'] ?? $item['badge'] }}</span>
                            </span>
                        @endif
                    </a>
                @else
                    <span
                        aria-disabled="true"
                        @class([
                            'flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium',
                            'text-stone-400' => ! $isDark,
                            'text-stone-500' => $isDark,
                        ])
                    >
                        <x-ui.icon :name="$item['icon']" class="size-5" />
                        <span>{{ $item['label'] }}</span>
                        <span
                            @class([
                                'ms-auto rounded-full px-2 py-0.5 text-xs font-normal',
                                'bg-stone-100 text-stone-500' => ! $isDark,
                                'bg-white/10 text-stone-400' => $isDark,
                            ])
                        >{{ __('nav.soon') }}</span>
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
