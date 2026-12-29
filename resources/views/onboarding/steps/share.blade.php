{{--
    Step 7: the share kit of the website just published (P2-13).
    $website, $share (ShareKit DTO, or null when the website went offline since).
--}}
@if ($share !== null)
    @include('websites.partials.share-kit-body', ['website' => $website, 'share' => $share])
@else
    <p class="text-sm text-stone-600">{{ __('publishing.state.not_live') }}</p>
@endif
