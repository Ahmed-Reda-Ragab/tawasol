{{--
    The professionals directory for staff: each listing with its website, field and place, and
    a form that takes it out or puts it back. The reason is required and audited.
    $listings, $websites (website id => WebsiteOverview|null), $categories, $governorates, $format.
--}}
<x-layouts::admin :title="__('nav.admin.directory')">
    @if ($listings->isEmpty())
        <x-ui.empty-state icon="search" :title="__('directory.admin.empty')" />
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($listings as $listing)
                @php($website = $websites[$listing->website_id] ?? null)
                <li class="flex flex-col gap-4 rounded-xl border border-stone-200 bg-white p-5 shadow-xs lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex min-w-0 flex-col gap-2 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($website)
                                <a href="{{ route('admin.websites.show', $website->id) }}" class="font-semibold text-brand-700 hover:underline"><bdi>{{ $website->name }}</bdi></a>
                                <x-ui.badge :color="$website->statusColor">{{ $website->statusLabel }}</x-ui.badge>
                            @else
                                <span class="font-semibold text-stone-900">{{ __('directory.admin.website_gone') }}</span>
                            @endif
                            <x-ui.badge :color="$listing->isRemoved() ? 'red' : 'green'">{{ $listing->isRemoved() ? __('directory.admin.removed_state') : __('directory.admin.visible') }}</x-ui.badge>
                        </div>
                        <p class="text-stone-600">
                            {{ $categories[$listing->category] ?? $listing->category }} ·
                            {{ $listing->governorate ? ($governorates[$listing->governorate] ?? $listing->governorate) : __('directory.card.online') }} ·
                            {{ $format->dateTime($listing->listed_at) }}
                        </p>
                        @if (filled($listing->removed_reason))
                            <p class="text-stone-600" dir="auto">{{ $listing->removed_reason }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.directory.'.($listing->isRemoved() ? 'update' : 'destroy'), $listing->id) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        @method($listing->isRemoved() ? 'PUT' : 'DELETE')
                        <x-ui.input name="reason" :id="'reason-'.$listing->id" :label="__('directory.admin.reason_label')" required minlength="5" maxlength="255" dir="auto" />
                        <x-ui.button type="submit" :variant="$listing->isRemoved() ? 'secondary' : 'danger'">{{ $listing->isRemoved() ? __('directory.admin.restore') : __('directory.admin.remove') }}</x-ui.button>
                    </form>
                </li>
            @endforeach
        </ul>

        {{ $listings->links() }}
    @endif
</x-layouts::admin>
