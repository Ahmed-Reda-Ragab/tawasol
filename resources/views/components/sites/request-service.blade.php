{{--
    "Request this service" on a services card (P1-45): only when the page has a service request
    section. It links to that form with the service chosen (?service={id}#service_request, which
    the server also reads), and with JavaScript the form selects the service in place and scrolls
    to it (data-request-service, resources/js/site/form.js). The draft preview keeps its own address.

    <x-sites.request-service :service-id="$service->id" :site="$site" class="…" />

    Props: service-id (a catalog service), site (SiteContext). The theme gives the classes.
--}}
@props([
    'serviceId',
    'site',
])

@if ($site->hasSection('service_request'))
    <a
        href="{{ $site->preview ? '#service_request' : '?service='.rawurlencode((string) $serviceId).'#service_request' }}"
        data-request-service="{{ $serviceId }}"
        {{ $attributes }}
    >
        {{ __('site.services.request', [], $site->locale->value) }}
        <x-ui.icon name="arrow-end" class="size-4 shrink-0" />
    </a>
@endif
