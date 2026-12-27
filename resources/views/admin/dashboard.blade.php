<x-layouts::admin :title="__('nav.admin.overview')">
    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $key => $value)
            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
                <dt class="text-sm text-stone-500">{{ __('admin.stats.'.$key) }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-stone-900">{{ $format->number($value) }}</dd>
            </div>
        @endforeach
    </dl>
</x-layouts::admin>
