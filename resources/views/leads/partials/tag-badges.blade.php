{{--
    A record's tags as small badges (P3-07). $tags: a collection of Tag models.
--}}
@if ($tags->isNotEmpty())
    <ul class="flex flex-wrap gap-1" aria-label="{{ __('crm.tags.title') }}">
        @foreach ($tags as $tag)
            <li><x-ui.badge :color="$tag->color" dir="auto">{{ $tag->name }}</x-ui.badge></li>
        @endforeach
    </ul>
@endif
