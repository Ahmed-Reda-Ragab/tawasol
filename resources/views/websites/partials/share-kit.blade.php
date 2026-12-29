{{--
    The share kit card (P2-13) on the website page, while the website is online.
    $website, $share (ShareKit DTO, or null while the website is not online).
--}}
@if ($share !== null)
    <x-ui.card :title="__('share.title')" :description="__('share.description')" id="share-kit">
        @include('websites.partials.share-kit-body', ['website' => $website, 'share' => $share])
    </x-ui.card>
@endif
