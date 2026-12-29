{{-- Editing or deleting an item of a profile list. The fields are the list's own partial, profile/items/forms/{collection}. --}}
@php
    $key = $collection->value;
    $name = $item->listTitle();
@endphp

<x-layouts::app :title="__('profile.collections.'.$key.'.edit_title')" :breadcrumbs="[['label' => __('profile.title'), 'url' => route('profile.edit')], ['label' => $collection->label(), 'url' => route($collection->route('index'))], ['label' => $name]]">
    <form method="POST" action="{{ route($collection->route('update'), $item) }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        @include("profile.items.forms.{$key}")

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.button type="button" variant="ghost" class="text-red-700" x-on:click="$dispatch('open-modal', 'delete-profile-item')">{{ __("profile.collections.{$key}.delete") }}</x-ui.button>

            <div class="flex gap-3">
                <x-ui.button variant="secondary" :href="route($collection->route('index'))">{{ __('profile.form.cancel') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('profile.form.save') }}</x-ui.button>
            </div>
        </div>
    </form>

    <form id="delete-profile-item-form" method="POST" action="{{ route($collection->route('destroy'), $item) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <x-ui.modal name="delete-profile-item" :title="__('profile.collections.'.$key.'.delete')" max-width="sm">
        <p class="text-sm text-stone-600">{{ __("profile.collections.{$key}.delete_confirm", ['name' => $name]) }}</p>

        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-profile-item')">{{ __('profile.form.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="delete-profile-item-form">{{ __("profile.collections.{$key}.delete") }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</x-layouts::app>
