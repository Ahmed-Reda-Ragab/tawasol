<x-layouts::app :title="__('services.edit_title')" :breadcrumbs="[['label' => __('services.title'), 'url' => route('services.index')], ['label' => $service->name]]">
    <form method="POST" action="{{ route('services.update', $service) }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        @include('services.partials.form')

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.button type="button" variant="ghost" class="text-red-700" x-on:click="$dispatch('open-modal', 'delete-service')">{{ __('services.delete') }}</x-ui.button>

            <div class="flex gap-3">
                <x-ui.button variant="secondary" :href="route('services.index')">{{ __('services.cancel') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('services.save') }}</x-ui.button>
            </div>
        </div>
    </form>

    <form id="delete-service-form" method="POST" action="{{ route('services.destroy', $service) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <x-ui.modal name="delete-service" :title="__('services.delete')" max-width="sm">
        <p class="text-sm text-stone-600">{{ __('services.delete_confirm', ['name' => $service->name]) }}</p>

        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-service')">{{ __('services.cancel') }}</x-ui.button>
            <x-ui.button variant="danger" type="submit" form="delete-service-form">{{ __('services.delete') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</x-layouts::app>
