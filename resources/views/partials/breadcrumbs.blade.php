{{-- $items: list of ['label' => string, 'url' => ?string]. The last item is the current page. --}}
@if (count($items) > 0)
    <nav aria-label="{{ __('ui.breadcrumbs') }}">
        <ol class="flex flex-wrap items-center gap-1.5 text-sm text-stone-500">
            @foreach ($items as $item)
                <li class="flex items-center gap-1.5">
                    @unless ($loop->first)
                        <x-ui.icon name="chevron-end" class="size-3.5 text-stone-400" />
                    @endunless

                    @if (! $loop->last && filled($item['url'] ?? null))
                        <a href="{{ $item['url'] }}" class="hover:text-stone-900">{{ $item['label'] }}</a>
                    @else
                        <span @if ($loop->last) aria-current="page" class="font-medium text-stone-900" @endif>{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
