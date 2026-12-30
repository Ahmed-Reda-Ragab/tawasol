{{--
    Tells the owner that Tawasol staff suspended one of their websites (P1-20): visitors
    see an "unavailable" page and it cannot be published until the suspension is lifted. Shows
    the message staff wrote for the owner and where to write back (config platform.support_email).
    $suspendedWebsites comes from the Sites module's view composer (SitesServiceProvider).
--}}
@foreach ($suspendedWebsites ?? [] as $suspendedWebsite)
    <div role="alert" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <x-ui.icon name="warning" class="size-5" />
        <div class="flex flex-1 flex-col gap-1">
            <p>{{ __('websites.suspended_banner.message', ['name' => $suspendedWebsite->name]) }}</p>
            @include('partials.app.suspension-reason', ['suspendedWebsite' => $suspendedWebsite])
        </div>
        <a href="{{ route('websites.show', $suspendedWebsite) }}" class="font-medium underline underline-offset-2 hover:text-red-950 focus-visible:outline-2 focus-visible:outline-red-700">{{ __('websites.suspended_banner.action') }}</a>
    </div>
@endforeach
