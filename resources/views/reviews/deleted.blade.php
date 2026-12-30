{{-- After a client deleted their review (ClientReviewController): their link no longer works. --}}
<x-layouts::guest :title="__('reviews.client.title')">
    <p role="status" class="text-center text-sm text-stone-700">{{ __('reviews.client.deleted') }}</p>
</x-layouts::guest>
