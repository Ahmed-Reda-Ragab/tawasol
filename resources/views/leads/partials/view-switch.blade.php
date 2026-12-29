{{--
    Switches between the leads list and the pipeline board (P3-02), keeping the
    filters both share. $current: 'list' or 'board'; $filters: LeadFilters.
--}}
@php
    $views = [
        'list' => ['url' => route('leads.index', $filters->query(['status' => null])), 'icon' => 'list-bullet', 'label' => __('crm.views.list')],
        'board' => ['url' => route('leads.board', $filters->query(['status' => null])), 'icon' => 'view-columns', 'label' => __('crm.views.board')],
    ];
@endphp

<nav aria-label="{{ __('crm.views.label') }}" class="inline-flex rounded-lg border border-stone-300 bg-white p-0.5 shadow-xs">
    @foreach ($views as $view => $link)
        <a
            href="{{ $link['url'] }}"
            @if ($view === $current) aria-current="page" @endif
            @class([
                'inline-flex min-h-9 items-center gap-1.5 rounded-md px-3 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                'bg-brand-600 text-white' => $view === $current,
                'text-stone-700 hover:bg-stone-100' => $view !== $current,
            ])
        >
            <x-ui.icon :name="$link['icon']" class="size-4" />
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
