<x-layouts::app :title="$website->name" :breadcrumbs="[['label' => __('websites.title'), 'url' => route('websites.index')], ['label' => $website->name]]">
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('websites.themes', $website)">{{ __('websites.show.change_theme') }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('websites.style.edit', $website)" icon="swatch">{{ __('style.customize') }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('websites.preview', $website)" target="_blank" icon="eye">{{ __('websites.show.preview') }}</x-ui.button>
        <x-ui.button :href="route('websites.sections.index', $website)" icon="pencil-square">{{ __('websites.show.edit') }}</x-ui.button>
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
            <x-ui.card :title="__('websites.show.sections')" :description="__('websites.show.sections_intro')">
                <x-slot:actions>
                    <x-ui.button variant="secondary" size="sm" :href="route('websites.sections.index', $website)" icon="pencil-square">{{ __('websites.show.edit_sections') }}</x-ui.button>
                </x-slot:actions>

                <ol class="divide-y divide-stone-200">
                    @foreach ($sections as $section)
                        <li class="flex items-center justify-between gap-3 py-3 text-sm first:pt-0 last:pb-0">
                            <span class="flex items-center gap-3">
                                <span class="w-5 text-stone-400 tabular-nums">{{ $loop->iteration }}</span>
                                <span class="font-medium text-stone-900">{{ __('sections.types.'.$section->type) }}</span>
                            </span>
                            @unless ($section->is_visible)
                                <x-ui.badge>{{ __('websites.show.hidden') }}</x-ui.badge>
                            @endunless
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>

            <x-ui.card :title="__('websites.show.rename')">
                <form method="POST" action="{{ route('websites.update', $website) }}" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                    @csrf
                    @method('PUT')
                    <div class="flex-1">
                        <x-ui.input name="name" :label="__('websites.fields.name')" :value="$website->name" required maxlength="120" />
                    </div>
                    <x-ui.button type="submit" variant="secondary">{{ __('websites.show.save') }}</x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <div class="flex flex-col gap-6">
            <x-ui.card :title="__('websites.show.details')">
                <dl class="flex flex-col gap-4 text-sm">
                    <div class="flex flex-col gap-1">
                        <dt class="text-stone-500">{{ __('websites.list.status') }}</dt>
                        <dd><x-ui.badge :color="$website->status->color()">{{ $website->status->label() }}</x-ui.badge></dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-stone-500">{{ __('websites.show.address') }}</dt>
                        <dd class="text-stone-700">{{ __('websites.show.address_pending') }}</dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-stone-500">{{ __('websites.show.languages') }}</dt>
                        <dd class="flex flex-wrap gap-x-3 gap-y-1">
                            @foreach ($website->languages() as $locale)
                                <a href="{{ route('websites.preview', ['website' => $website, 'lang' => $locale->value]) }}" target="_blank" class="font-medium text-brand-700 hover:underline">
                                    {{ $locale->nativeName() }}<span class="sr-only"> ({{ __('websites.show.preview_in', ['language' => $locale->nativeName()]) }})</span>
                                </a>
                            @endforeach
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1">
                        <dt class="text-stone-500">{{ __('websites.show.theme') }}</dt>
                        <dd class="flex flex-wrap items-center gap-x-3 gap-y-1 text-stone-700">
                            {{ $theme->name() }}
                            <a href="{{ route('websites.themes', $website) }}" class="font-medium text-brand-700 hover:underline">{{ __('websites.show.change_theme') }}</a>
                            <a href="{{ route('websites.style.edit', $website) }}" class="font-medium text-brand-700 hover:underline">{{ __('style.customize') }}</a>
                        </dd>
                    </div>
                    @if ($preset)
                        <div class="flex flex-col gap-1">
                            <dt class="text-stone-500">{{ __('websites.show.preset') }}</dt>
                            <dd class="text-stone-700">{{ $preset->name() }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>

            <x-ui.card :title="__('websites.show.danger')" :description="__('websites.show.danger_intro')">
                <x-ui.button variant="secondary" class="text-red-700" x-on:click="$dispatch('open-modal', 'delete-website')">{{ __('websites.delete') }}</x-ui.button>
            </x-ui.card>
        </div>
    </div>

    <form id="delete-website-form" method="POST" action="{{ route('websites.destroy', $website) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <x-ui.modal name="delete-website" :title="__('websites.delete')" max-width="sm">
        <p class="text-sm text-stone-600">{{ __('websites.delete_confirm', ['name' => $website->name]) }}</p>

        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-website')">{{ __('websites.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="delete-website-form">{{ __('websites.delete') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</x-layouts::app>
