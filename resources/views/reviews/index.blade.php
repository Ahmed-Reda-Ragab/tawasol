{{--
    The reviews clients sent (ReviewController), newest first: publish or hide each; the text is
    the client's and cannot be edited. $reviews (paginator), $websiteNames (id => name), $format.
--}}
<x-layouts::app help="reviews"
    :title="__('reviews.owner.title')"
    :breadcrumbs="[['label' => __('crm.title'), 'url' => route('leads.index')], ['label' => __('reviews.owner.title')]]"
>
    @include('leads.partials.crm-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __('reviews.owner.list_intro') }}</p>

    @if ($reviews->isEmpty())
        <x-ui.empty-state icon="chat" :title="__('reviews.owner.empty_title')" :description="__('reviews.owner.empty_body')" />
    @else
        <ul class="flex flex-col gap-3" data-reviews="list">
            @foreach ($reviews as $review)
                <li class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-4 shadow-xs">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="font-medium text-stone-900" dir="auto">{{ $review->display_name }}</span>
                        <x-ui.badge color="amber">{{ __('reviews.rating', ['rating' => $review->rating]) }}</x-ui.badge>
                        @if ($review->isPublished())
                            <x-ui.badge color="green">{{ __('reviews.owner.status.published') }}</x-ui.badge>
                        @else
                            <x-ui.badge>{{ $review->decided_at === null ? __('reviews.owner.status.waiting') : __('reviews.owner.status.hidden') }}</x-ui.badge>
                        @endif
                        <span class="ms-auto text-xs text-stone-500">{{ $format->date($review->submitted_at) }}</span>
                    </div>
                    <p class="text-sm break-words whitespace-pre-line text-stone-800" dir="auto">{{ $review->body }}</p>
                    <div class="flex flex-wrap items-center gap-3 border-t border-stone-100 pt-3 text-sm">
                        <form method="POST" action="{{ route('reviews.update', $review) }}" class="flex flex-wrap gap-2">
                            @csrf
                            @method('PATCH')
                            @unless ($review->isPublished())
                                <x-ui.button type="submit" name="published" value="1" size="sm">{{ __('reviews.owner.publish') }}</x-ui.button>
                            @endunless
                            @if ($review->isPublished() || $review->decided_at === null)
                                <x-ui.button type="submit" name="published" value="0" size="sm" variant="secondary">{{ __('reviews.owner.hide') }}</x-ui.button>
                            @endif
                        </form>
                        <a href="{{ route('leads.show', $review->lead_id) }}" class="font-medium text-brand-700 hover:underline">{{ __('reviews.owner.lead') }}</a>
                        <span class="ms-auto text-stone-500" dir="auto">{{ $websiteNames[$review->website_id] ?? '' }}</span>
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $reviews->links() }}
    @endif
</x-layouts::app>
