{{--
    One client review (Reviews\DTOs\PublishedReview): its stars, said in words for screen
    readers, the client's text in a <blockquote> and their name in the <figcaption>.

    <x-sites.review :review="$review" :locale="$locale" />
--}}
@props([
    'review',
    'locale',
])

<figure {{ $attributes->class('flex h-full flex-col gap-5 rounded-site border border-line bg-surface p-6 sm:p-8') }}>
    <p class="flex gap-1 text-accent" data-rating="{{ $review->rating }}">
        <span class="sr-only">{{ __('site.reviews.rating', ['rating' => $review->rating], $locale) }}</span>
        @for ($star = 1; $star <= 5; $star++)
            <svg class="size-5" viewBox="0 0 24 24" fill="{{ $star <= $review->rating ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="m12 3.5 2.6 5.3 5.9.9-4.2 4.1 1 5.8-5.3-2.8-5.3 2.8 1-5.8L3.5 9.7l5.9-.9L12 3.5Z" /></svg>
        @endfor
    </p>

    <blockquote dir="auto" class="flex-1 text-lg leading-relaxed whitespace-pre-line">{{ $review->body }}</blockquote>

    <figcaption dir="auto" class="font-semibold">{{ $review->name }}</figcaption>
</figure>
