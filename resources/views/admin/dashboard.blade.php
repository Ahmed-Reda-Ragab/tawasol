{{--
    Admin overview: platform counts, what is failing (queued jobs; owner alerts that
    failed for good in the last few days) and what waits for moderation, with links.
--}}
<x-layouts::admin :title="__('nav.admin.overview')">
    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $key => $value)
            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
                <dt class="text-sm text-stone-500">{{ __('admin.stats.'.$key) }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-stone-900">{{ $format->number($value) }}</dd>
            </div>
        @endforeach
    </dl>

    <section aria-labelledby="admin-health" class="flex flex-col gap-3">
        <h2 id="admin-health" class="text-base font-semibold text-stone-900">{{ __('admin.health.title') }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($health as $key => $value)
                <div @class(['rounded-xl border bg-white p-5 shadow-xs', 'border-red-200' => $value > 0, 'border-stone-200' => $value === 0])>
                    <dt class="text-sm text-stone-500">{{ __('admin.health.'.$key) }}</dt>
                    <dd @class(['mt-1 text-2xl font-semibold', 'text-red-700' => $value > 0, 'text-stone-900' => $value === 0])>{{ $format->number($value) }}</dd>
                    <dd class="mt-1 text-xs text-stone-500">{{ __('admin.health.'.$key.'_hint', ['days' => $format->number(\App\Http\Controllers\Admin\DashboardController::RECENT_DAYS)]) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section aria-labelledby="admin-moderation" class="flex flex-col gap-3">
        <h2 id="admin-moderation" class="text-base font-semibold text-stone-900">{{ __('admin.moderation.title') }}</h2>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($moderation as $key => $item)
                <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
                    <dt class="text-sm text-stone-500">{{ __('admin.moderation.'.$key) }}</dt>
                    <dd class="mt-1 text-2xl font-semibold text-stone-900">{{ $format->number($item['count']) }}</dd>
                    <dd class="mt-1 text-sm"><a href="{{ $item['url'] }}" class="font-medium text-brand-700 hover:underline">{{ __('admin.moderation.view') }}</a></dd>
                </div>
            @endforeach
        </dl>
    </section>
</x-layouts::admin>
