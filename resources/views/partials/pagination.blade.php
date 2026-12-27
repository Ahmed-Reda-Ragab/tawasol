{{--
    Default view for $paginator->links() (registered in AppServiceProvider).
    Replaces Laravel's Tailwind view, whose physical classes break in RTL.
    Handles length-aware paginators (page numbers and totals) and simple ones (previous/next only).
--}}
@php($formatter = \App\Support\Localization\LocalizedFormatter::current())

@if ($paginator->hasPages())
    <nav aria-label="{{ __('ui.pagination') }}" class="flex flex-wrap items-center justify-between gap-4">
        @if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <p class="text-sm text-stone-600">
                {{ __('ui.showing_results', [
                    'first' => $formatter->number((int) $paginator->firstItem()),
                    'last' => $formatter->number((int) $paginator->lastItem()),
                    'total' => $formatter->number($paginator->total()),
                ]) }}
            </p>
        @endif

        <ul class="flex items-center gap-1 text-sm">
            <li>
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="flex size-9 items-center justify-center rounded-lg text-stone-300">
                        <x-ui.icon name="chevron-start" class="size-4" />
                        <span class="sr-only">{{ __('pagination.previous') }}</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex size-9 items-center justify-center rounded-lg text-stone-600 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600">
                        <x-ui.icon name="chevron-start" class="size-4" />
                        <span class="sr-only">{{ __('pagination.previous') }}</span>
                    </a>
                @endif
            </li>

            @isset($elements)
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li><span class="flex size-9 items-center justify-center text-stone-400">…</span></li>
                    @else
                        @foreach ($element as $page => $url)
                            <li>
                                @if ($page === $paginator->currentPage())
                                    <span aria-current="page" class="flex size-9 items-center justify-center rounded-lg bg-brand-600 font-medium text-white">{{ $formatter->number($page) }}</span>
                                @else
                                    <a href="{{ $url }}" aria-label="{{ __('ui.go_to_page', ['page' => $formatter->number($page)]) }}" class="flex size-9 items-center justify-center rounded-lg text-stone-700 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600">{{ $formatter->number($page) }}</a>
                                @endif
                            </li>
                        @endforeach
                    @endif
                @endforeach
            @endisset

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex size-9 items-center justify-center rounded-lg text-stone-600 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600">
                        <x-ui.icon name="chevron-end" class="size-4" />
                        <span class="sr-only">{{ __('pagination.next') }}</span>
                    </a>
                @else
                    <span aria-disabled="true" class="flex size-9 items-center justify-center rounded-lg text-stone-300">
                        <x-ui.icon name="chevron-end" class="size-4" />
                        <span class="sr-only">{{ __('pagination.next') }}</span>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
