{{--
    The website's place in the professionals directory: off until its owner turns it on.
    $website, $isLive; $listing (DirectoryListing or null), $directoryCategories,
    $directoryGovernorates and $suggestedCategory come from the Directory module's view composer.
--}}
<x-ui.card :title="__('directory.listing.title')" :description="__('directory.listing.intro')" data-website="directory">
    <x-slot:actions>
        @if ($listing?->isRemoved())
            <x-ui.badge color="red">{{ __('directory.listing.removed_badge') }}</x-ui.badge>
        @elseif ($listing === null)
            <x-ui.badge>{{ __('directory.listing.off') }}</x-ui.badge>
        @elseif ($isLive)
            <x-ui.badge color="green">{{ __('directory.listing.on') }}</x-ui.badge>
        @else
            <x-ui.badge color="amber">{{ __('directory.listing.waiting') }}</x-ui.badge>
        @endif
    </x-slot:actions>

    @if ($listing?->isRemoved())
        <p class="text-sm text-stone-700">
            {{ __('directory.listing.removed') }}
            @if (filled(config('platform.support_email')))
                {{ __('directory.listing.removed_contact', ['email' => config('platform.support_email')]) }}
            @endif
        </p>
    @else
        <form method="POST" action="{{ route('websites.directory.update', $website) }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.select name="category" id="directory-category" :label="__('directory.fields.category')" :options="$directoryCategories" :value="$listing->category ?? $suggestedCategory" :placeholder="__('directory.choose')" required />
                <x-ui.select name="governorate" id="directory-governorate" :label="__('directory.fields.governorate')" :options="$directoryGovernorates" :value="$listing?->governorate" :placeholder="__('directory.choose')" />
            </div>
            <x-ui.checkbox name="works_online" :label="__('directory.fields.works_online')" :checked="$listing->works_online ?? false" />
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button type="submit" variant="secondary">{{ $listing === null ? __('directory.listing.join') : __('directory.listing.save') }}</x-ui.button>
                @if ($listing !== null)
                    <x-ui.button type="submit" variant="ghost" form="leave-directory-form">{{ __('directory.listing.leave') }}</x-ui.button>
                @endif
                <a href="{{ route('explore.index') }}" target="_blank" class="text-sm font-medium text-brand-700 hover:underline">{{ __('directory.listing.open') }}</a>
            </div>
        </form>

        @if ($listing !== null)
            <form id="leave-directory-form" method="POST" action="{{ route('websites.directory.destroy', $website) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    @endif
</x-ui.card>
