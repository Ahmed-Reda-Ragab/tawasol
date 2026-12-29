{{--
    One-time messages: session('status') for success (Fortify's key), session('error') for failures.
    A failure at a plan limit also carries session('upgrade'), the entitlement hit: the upgrade
    prompt (Billing, S16-05) is shown in its place, naming the limit and linking to the plans.
    Fortify sets some statuses as keys ("verification-link-sent"); those are shown from lang/*/auth.php.
--}}
@php
    $status = session('status');
    if (is_string($status) && \Illuminate\Support\Facades\Lang::has('auth.status.'.$status)) {
        $status = __('auth.status.'.$status);
    }

    $upgrade = session('upgrade');
    $upgrade = is_string($upgrade) && $upgrade !== '' && app(\App\Support\Tenancy\CurrentWorkspace::class)->has() ? $upgrade : null;

    $messages = array_filter([
        'success' => $status,
        'error' => $upgrade === null ? session('error') : null,
    ]);
@endphp

@if ($upgrade !== null)
    <x-billing.upgrade-prompt :entitlement="$upgrade" />
@endif

@foreach ($messages as $type => $message)
    <div
        role="{{ $type === 'error' ? 'alert' : 'status' }}"
        x-data="{ shown: true }"
        x-show="shown"
        @class([
            'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
            'border-emerald-200 bg-emerald-50 text-emerald-800' => $type === 'success',
            'border-red-200 bg-red-50 text-red-800' => $type === 'error',
        ])
    >
        <x-ui.icon :name="$type === 'error' ? 'warning' : 'check-circle'" class="size-5" />
        <p class="flex-1">{{ $message }}</p>
        <button
            type="button"
            x-on:click="shown = false"
            class="-m-1 rounded p-1 opacity-70 hover:opacity-100 focus-visible:outline-2 focus-visible:outline-current"
        >
            <span class="sr-only">{{ __('ui.dismiss') }}</span>
            <x-ui.icon name="x" class="size-4" />
        </button>
    </div>
@endforeach
