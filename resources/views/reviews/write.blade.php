{{--
    The client's page behind their link (ClientReviewController): the form once, then what they
    wrote with a way to delete it; or a notice when the link has expired.
    $review, $token, $business (the website's name).
--}}
<x-layouts::guest :title="__('reviews.client.title')">
    @if ($review->isExpired())
        <p class="text-center text-sm leading-relaxed text-stone-700">{{ __('reviews.client.expired') }}</p>
    @elseif ($review->isSubmitted())
        <div class="flex flex-col gap-5" data-review="sent">
            <p class="text-sm leading-relaxed text-stone-600">{{ __('reviews.client.sent', ['business' => $business]) }}</p>

            <figure class="flex flex-col gap-2 rounded-xl border border-stone-200 p-4">
                <p class="text-sm text-stone-600">{{ __('reviews.rating', ['rating' => $review->rating]) }}</p>
                <blockquote dir="auto" class="text-sm whitespace-pre-line text-stone-900">{{ $review->body }}</blockquote>
                <figcaption dir="auto" class="text-sm font-semibold">{{ $review->display_name }}</figcaption>
            </figure>

            <form method="POST" action="{{ route('review.destroy', $token) }}" class="flex flex-col gap-2">
                @csrf
                @method('DELETE')
                <p class="text-xs text-stone-600">{{ __('reviews.client.delete_hint') }}</p>
                <x-ui.button type="submit" variant="danger" size="sm" icon="trash" class="self-start">{{ __('reviews.client.delete') }}</x-ui.button>
            </form>
        </div>
    @else
        <form method="POST" action="{{ route('review.store', $token) }}" class="flex flex-col gap-5" data-review="form">
            @csrf
            <p class="text-sm leading-relaxed text-stone-600">{{ __('reviews.client.intro', ['business' => $business]) }}</p>

            <fieldset class="flex flex-col gap-2">
                <legend class="mb-2 text-sm font-medium text-stone-800">{{ __('reviews.form.rating') }}</legend>
                <div class="grid grid-cols-5 gap-2">
                    @for ($rating = 1; $rating <= 5; $rating++)
                        <label class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border border-stone-300 px-2 py-2 text-sm font-medium has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:text-brand-800 has-focus-visible:outline-2 has-focus-visible:outline-brand-600">
                            <input type="radio" name="rating" value="{{ $rating }}" class="sr-only" required @checked((int) old('rating') === $rating)>
                            <span aria-hidden="true">{{ $rating }} ★</span>
                            <span class="sr-only">{{ __('reviews.rating', ['rating' => $rating]) }}</span>
                        </label>
                    @endfor
                </div>
                <x-ui.error for="rating" />
            </fieldset>

            <x-ui.textarea name="body" :label="__('reviews.form.body')" :hint="__('reviews.form.body_hint')" rows="5" minlength="10" maxlength="1000" dir="auto" required />
            <x-ui.input name="display_name" :label="__('reviews.form.name')" :hint="__('reviews.form.name_hint')" maxlength="80" dir="auto" autocomplete="name" required />
            <x-ui.checkbox name="consent" :label="__('reviews.form.consent', ['business' => $business])" required />

            <x-ui.button type="submit" class="w-full">{{ __('reviews.form.submit') }}</x-ui.button>
            <p class="text-xs leading-relaxed text-stone-600">{{ __('reviews.form.privacy') }}</p>
        </form>
    @endif
</x-layouts::guest>
