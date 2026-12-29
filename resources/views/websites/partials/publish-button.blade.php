{{--
    The Publish / Update site button (P1-09), on the website page and in the editor header.
    $website, $publication (PublicationState). Disabled while the website is suspended,
    while the checks find a blocking problem (when they ran), and when the site online is
    already up to date. Goes back to the page it was pressed on.
--}}
@php
    $blocked = $publication->report !== null && ! $publication->report->passes();
    $upToDate = $publication->isLive && ! $publication->hasUnpublishedChanges;
    $disabled = $publication->status === \App\Modules\Sites\Enums\WebsiteStatus::Suspended || $blocked || $upToDate;
@endphp

<form method="POST" action="{{ route('websites.publication.store', $website) }}">
    @csrf
    <x-ui.button type="submit" icon="globe" :disabled="$disabled" :size="$size ?? 'md'">
        {{ $publication->isUpdate() ? __('publishing.actions.update') : __('publishing.actions.publish') }}
    </x-ui.button>
</form>
