{{-- Adding an item to a profile list. The fields are the list's own partial, profile/items/forms/{collection}. --}}
@php
    $key = $collection->value;
    $title = __("profile.collections.{$key}.create_title");
@endphp

<x-layouts::app :title="$title" :breadcrumbs="[['label' => __('profile.title'), 'url' => route('profile.edit')], ['label' => $collection->label(), 'url' => route($collection->route('index'))], ['label' => $title]]">
    <form method="POST" action="{{ route($collection->route('store')) }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf

        @include("profile.items.forms.{$key}")

        <div class="flex justify-end gap-3">
            <x-ui.button variant="secondary" :href="route($collection->route('index'))">{{ __('profile.form.cancel') }}</x-ui.button>
            <x-ui.button type="submit">{{ __('profile.form.create') }}</x-ui.button>
        </div>
    </form>
</x-layouts::app>
