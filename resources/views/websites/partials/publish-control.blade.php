{{--
    The editor header's publishing control (P1-09): a "changes not published" badge and a
    link to the website while it is online, then Publish / Update site. The checks list
    is on the website page, where a refused publish leads.
    $website, $publication (PublicationState, checks not run).
--}}
@if ($publication->isLive)
    @if ($publication->hasUnpublishedChanges)
        <x-ui.badge color="amber">{{ __('publishing.state.changes') }}</x-ui.badge>
    @endif
    <x-ui.button variant="ghost" :href="$publication->url" target="_blank" rel="noopener" icon="globe">{{ __('publishing.actions.open') }}</x-ui.button>
@endif
@include('websites.partials.publish-button', ['website' => $website, 'publication' => $publication])
