<x-layouts::app :title="__('services.create_title')" :breadcrumbs="[['label' => __('services.title'), 'url' => route('services.index')], ['label' => __('services.create_title')]]">
    <form method="POST" action="{{ route('services.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf

        @include('services.partials.form')

        <div class="flex justify-end gap-3">
            <x-ui.button variant="secondary" :href="route('services.index')">{{ __('services.cancel') }}</x-ui.button>
            <x-ui.button type="submit">{{ __('services.create') }}</x-ui.button>
        </div>
    </form>
</x-layouts::app>
