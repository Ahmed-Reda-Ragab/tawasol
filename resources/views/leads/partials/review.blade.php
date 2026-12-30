{{--
    Asking a won lead's client for a review. $lead; $review (Review or null), $canAskForReview and
    $clientHasEmail come from the Reviews module's view composer. The link shows once, right after
    it is made (ReviewRequestController), because only its hash is stored.
--}}
@if ($review !== null || $canAskForReview)
    @php($link = session(\App\Modules\Reviews\Http\Controllers\ReviewRequestController::LINK))
    @php($whatsapp = session(\App\Modules\Reviews\Http\Controllers\ReviewRequestController::WHATSAPP))

    <x-ui.card :title="__('reviews.owner.card_title')" id="review" data-lead="review">
        <div class="flex flex-col gap-4 text-sm">
            @if ($review?->isSubmitted())
                <p class="text-stone-700">{{ __('reviews.owner.received', ['rating' => $review->rating]) }}</p>
                <a href="{{ route('reviews.index') }}" class="font-medium text-brand-700 hover:underline">{{ __('reviews.owner.open') }}</a>
            @elseif ($link)
                <p class="text-stone-700">{{ __('reviews.owner.link_hint') }}</p>
                <x-ui.input name="review_link" :label="__('reviews.owner.link')" :value="$link" readonly dir="ltr" x-data x-on:focus="$el.select()" />
                @if ($whatsapp)
                    <x-ui.button :href="$whatsapp" icon="chat" target="_blank" rel="noopener noreferrer">{{ __('reviews.owner.send_whatsapp') }}</x-ui.button>
                @endif
            @else
                <p class="text-stone-700">{{ $review === null ? __('reviews.owner.intro') : __('reviews.owner.waiting') }}</p>
                @if ($canAskForReview)
                    <form method="POST" action="{{ route('leads.review-request.store', $lead) }}" class="flex flex-wrap gap-2">
                        @csrf
                        <x-ui.button type="submit" name="channel" value="link" size="sm" icon="chat">{{ __('reviews.owner.make_link') }}</x-ui.button>
                        @if ($clientHasEmail)
                            <x-ui.button type="submit" name="channel" value="email" size="sm" variant="secondary" icon="envelope">{{ __('reviews.owner.send_email') }}</x-ui.button>
                        @endif
                    </form>
                @endif
            @endif
        </div>
    </x-ui.card>
@endif
