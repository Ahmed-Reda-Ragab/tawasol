<x-layouts::app :title="__('nav.dashboard')">
    <x-ui.card>
        <div class="flex flex-col gap-1">
            <p class="text-lg font-semibold text-stone-900">{{ __('dashboard.greeting', ['name' => auth()->user()->name]) }}</p>
            <p class="text-sm text-stone-600">{{ __('dashboard.workspace', ['workspace' => $workspace->name]) }}</p>
        </div>
    </x-ui.card>

    <x-ui.empty-state
        icon="globe"
        :title="__('dashboard.empty.title')"
        :description="__('dashboard.empty.description')"
    />
</x-layouts::app>
