<x-layouts::admin :title="__('nav.admin.workspaces')">
    @include('partials.admin.search', ['label' => __('admin.workspaces.search')])

    @if ($workspaces->isEmpty())
        <x-ui.empty-state icon="building" :title="__('admin.no_results')" />
    @else
        <x-ui.table :caption="__('nav.admin.workspaces')">
            <x-slot:head>
                <x-ui.table.th>{{ __('admin.workspaces.name') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.workspaces.owner') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.workspaces.members') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.workspaces.language') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.joined') }}</x-ui.table.th>
            </x-slot:head>

            @foreach ($workspaces as $workspace)
                <tr>
                    <x-ui.table.td class="font-medium text-stone-900">
                        <bdi>{{ $workspace->name }}</bdi>
                        @if ($workspace->beta)
                            <x-ui.badge color="brand" class="ms-1">{{ __('beta.badge') }}</x-ui.badge>
                        @endif
                    </x-ui.table.td>
                    <x-ui.table.td>
                        <div class="flex flex-col">
                            <bdi>{{ $workspace->ownerName }}</bdi>
                            <span dir="ltr" class="text-start text-xs text-stone-500">{{ $workspace->ownerEmail }}</span>
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td>{{ $format->number($workspace->membersCount) }}</x-ui.table.td>
                    <x-ui.table.td>{{ \App\Enums\Locale::tryFrom($workspace->defaultLocale)?->nativeName() ?? $workspace->defaultLocale }}</x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">{{ $format->date($workspace->createdAt) }}</x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>

        {{ $workspaces->links() }}
    @endif
</x-layouts::admin>
