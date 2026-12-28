{{--
    Short points with a check mark each, such as the About checklist.
    $items (list<string>), $listClass (the <ul>), $iconClass (size and colour of the mark).
--}}
@if ($items !== [])
    <ul class="{{ $listClass ?? 'grid gap-3' }}">
        @foreach ($items as $item)
            <li class="flex items-start gap-3">
                <x-ui.icon name="check-circle" class="{{ $iconClass ?? 'mt-0.5 size-5 text-accent' }}" />
                <span dir="auto">{{ $item }}</span>
            </li>
        @endforeach
    </ul>
@endif
