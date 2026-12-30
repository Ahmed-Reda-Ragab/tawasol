{{--
    The website page's publishing card (P1-09): where the website is online (with a copy
    button), the version online and whether the draft has unpublished changes, the
    pre-publish checks, and the Publish / Update site / Unpublish controls.
    $website, $publication (PublicationState, with its checks report).
--}}
@php
    $report = $publication->report;
    $suspended = $publication->status === \App\Modules\Sites\Enums\WebsiteStatus::Suspended;
    $unpublished = $publication->status === \App\Modules\Sites\Enums\WebsiteStatus::Unpublished;
@endphp

<x-ui.card :title="__('publishing.title')" :description="__('publishing.intro')">
    <x-slot:actions>
        @include('websites.partials.publish-button', ['website' => $website, 'publication' => $publication])
    </x-slot:actions>

    <div class="flex flex-col gap-6">
        @if ($publication->isLive)
            <div class="flex flex-col gap-2">
                <p class="text-sm text-stone-500">{{ __('publishing.state.live') }}</p>
                <div class="flex flex-wrap items-center gap-3" x-data="{ copied: false }">
                    <a href="{{ $publication->url }}" target="_blank" rel="noopener" dir="ltr" class="font-medium break-all text-brand-700 hover:underline">{{ $publication->host }}</a>
                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        icon="document-duplicate"
                        x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($publication->url) }}).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                    >
                        <span x-show="! copied">{{ __('publishing.actions.copy') }}</span>
                        <span x-show="copied" x-cloak role="status">{{ __('publishing.actions.copied') }}</span>
                    </x-ui.button>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm text-stone-500">
                    @if ($publication->versionNumber !== null && $publication->publishedAt !== null)
                        <span>{{ __('publishing.state.version', ['number' => $publication->versionNumber, 'date' => $publication->publishedAt->diffForHumans()]) }}</span>
                    @endif
                    @if ($publication->hasUnpublishedChanges)
                        <x-ui.badge color="amber">{{ __('publishing.state.changes') }}</x-ui.badge>
                    @else
                        <x-ui.badge color="green">{{ __('publishing.state.up_to_date') }}</x-ui.badge>
                    @endif
                </div>
                @if ($publication->hasUnpublishedChanges)
                    <p class="text-sm text-stone-600">{{ __('publishing.state.changes_hint') }}</p>
                @endif
            </div>
        @elseif ($suspended)
            <div class="flex items-start gap-2 text-sm text-red-700">
                <x-ui.icon name="warning" class="size-5 shrink-0" />
                <div class="flex flex-col gap-1">
                    <p>{{ __('publishing.state.suspended') }}</p>
                    @include('partials.app.suspension-reason', ['suspendedWebsite' => $website])
                </div>
            </div>
        @elseif ($unpublished)
            <p class="text-sm text-stone-600">{{ __('publishing.state.unpublished') }}</p>
        @else
            <p class="text-sm text-stone-600">{{ __('publishing.state.not_live') }}</p>
        @endif

        @if ($report !== null && ! $suspended)
            @include('websites.partials.publish-checks', ['report' => $report])
        @endif
    </div>

    @if ($publication->isLive)
        <x-slot:footer>
            <x-ui.button variant="secondary" size="sm" x-on:click="$dispatch('open-modal', 'unpublish-website')">{{ __('publishing.actions.unpublish') }}</x-ui.button>
        </x-slot:footer>
    @endif
</x-ui.card>

@if ($publication->isLive)
    <form id="unpublish-website-form" method="POST" action="{{ route('websites.publication.destroy', $website) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <x-ui.modal name="unpublish-website" :title="__('publishing.actions.unpublish')" max-width="sm">
        <p class="text-sm text-stone-600">{{ __('publishing.unpublish_confirm', ['name' => $website->name]) }}</p>

        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'unpublish-website')">{{ __('publishing.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="unpublish-website-form">{{ __('publishing.actions.unpublish') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
@endif
