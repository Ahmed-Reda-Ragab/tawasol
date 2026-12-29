{{--
    "Your data" (P3-13): the CSV exports of contacts and leads (the crm.export plan feature)
    and the export of the whole workspace, sent by email. Settings\DataController.
--}}
<x-layouts::app help="export-deletion" :title="__('data.title')" :breadcrumbs="[['label' => __('nav.settings')], ['label' => __('data.title')]]">
    @include('partials.settings-nav')

    <x-ui.card :title="__('data.exports.title')" :description="__('data.exports.description')">
        @if ($canExportCsv)
            <div class="flex flex-wrap gap-3">
                <x-ui.button variant="secondary" :href="route('exports.show', 'contacts')" icon="arrow-down-tray">{{ __('data.exports.contacts') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('exports.show', 'leads')" icon="arrow-down-tray">{{ __('data.exports.leads') }}</x-ui.button>
            </div>
            <p class="mt-3 text-xs text-stone-500">{{ __('data.exports.format') }}</p>
        @else
            <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <x-ui.icon name="lock" class="size-5 shrink-0" />
                <p>{{ __('data.exports.locked') }}</p>
            </div>
        @endif
    </x-ui.card>

    @if ($isOwner)
        <x-ui.card class="mt-6" :title="__('data.workspace_export.title')" :description="__('data.workspace_export.description')">
            <form method="POST" action="{{ route('settings.data.export.store') }}">
                @csrf
                <x-ui.button type="submit" variant="secondary" icon="arrow-down-tray">{{ __('data.workspace_export.action') }}</x-ui.button>
            </form>
            <p class="mt-3 text-xs text-stone-500">{{ __('data.workspace_export.note', ['hours' => \App\Modules\Workspace\Services\WorkspaceExports::LINK_HOURS]) }}</p>
        </x-ui.card>
    @endif
</x-layouts::app>
