{{--
    Every website, for staff (P1-20): search by name or address (a slug, a host or a URL),
    filter by status. Deleted websites stay listed, marked as such.
--}}
<x-layouts::admin :title="__('nav.admin.websites')">
    <form method="GET" role="search" class="flex flex-wrap items-end gap-2">
        <div class="w-full sm:w-80">
            <x-ui.input name="q" type="search" :label="__('admin.websites.search')" :value="$term" autocomplete="off" />
        </div>
        <div class="w-full sm:w-48">
            <x-ui.select name="status" :label="__('admin.websites.status')" :options="$statuses" :value="$status" :placeholder="__('admin.websites.any_status')" />
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('admin.search') }}</x-ui.button>
        @if ($term !== '' || $status !== '')
            <x-ui.button :href="url()->current()" variant="ghost">{{ __('admin.clear_search') }}</x-ui.button>
        @endif
    </form>

    @if ($websites->isEmpty())
        <x-ui.empty-state icon="globe" :title="__('admin.no_results')" />
    @else
        <x-ui.table :caption="__('nav.admin.websites')">
            <x-slot:head>
                <x-ui.table.th>{{ __('admin.websites.name') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.websites.address') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.websites.status') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.websites.published') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.websites.created') }}</x-ui.table.th>
            </x-slot:head>

            @foreach ($websites as $website)
                <tr>
                    <x-ui.table.td class="font-medium text-stone-900">
                        <a href="{{ route('admin.websites.show', $website->id) }}" class="text-brand-700 hover:underline"><bdi>{{ $website->name }}</bdi></a>
                    </x-ui.table.td>
                    <x-ui.table.td dir="ltr" class="text-start">{{ $website->host }}</x-ui.table.td>
                    <x-ui.table.td>
                        <div class="flex flex-wrap gap-1">
                            <x-ui.badge :color="$website->statusColor">{{ $website->statusLabel }}</x-ui.badge>
                            @if ($website->isDeleted())
                                <x-ui.badge color="stone">{{ __('admin.websites.deleted') }}</x-ui.badge>
                            @endif
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">{{ $website->publishedAt ? $format->date($website->publishedAt) : '—' }}</x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">{{ $format->date($website->createdAt) }}</x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>

        {{ $websites->links() }}
    @endif
</x-layouts::admin>
