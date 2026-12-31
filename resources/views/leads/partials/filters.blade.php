{{--
    The leads filters and search (P3-01), shared by the list and the board. Every
    value is kept in the query string. On phones the search stays in view and the
    other filters fold into a panel behind a "Filters" button; from md up they
    show in one row.

    $action: the page the form reloads · $filters: LeadFilters · $websiteNames,
    $formNames, $serviceNames: id => name · $tags: the workspace's tags · $keepStatus: whether
    the list's status filter is carried along.
--}}
@php
    $statusValue = $filters->statusValue();
    $panelCount = $filters->panelCount();
    $clearUrl = $keepStatus && $statusValue !== \App\Modules\Crm\Services\LeadFilters::OPEN ? $action.'?'.http_build_query(['status' => $statusValue]) : $action;
@endphp

<form
    method="GET"
    action="{{ $action }}"
    role="search"
    aria-label="{{ __('crm.filters.label') }}"
    x-data="{ open: @js($panelCount > 0) }"
    class="flex flex-col gap-3"
    data-leads="filters"
>
    @if ($keepStatus && $statusValue !== \App\Modules\Crm\Services\LeadFilters::OPEN)
        <input type="hidden" name="status" value="{{ $statusValue }}">
    @endif
    @if ($filters->due !== null)
        <input type="hidden" name="due" value="{{ $filters->due }}">
    @endif

    <div class="flex items-end gap-2">
        <div class="min-w-0 flex-1">
            <label for="leads-search" class="sr-only">{{ __('crm.filters.search') }}</label>
            <div class="relative">
                <x-ui.icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-stone-400" />
                <input
                    type="search"
                    name="q"
                    id="leads-search"
                    value="{{ $filters->search }}"
                    maxlength="{{ \App\Modules\Crm\Services\LeadFilters::SEARCH_MAX_LENGTH }}"
                    placeholder="{{ __('crm.filters.search_placeholder') }}"
                    dir="auto"
                    class="block w-full rounded-lg border border-stone-300 bg-white py-2 ps-9 pe-3 text-sm text-stone-900 shadow-xs placeholder:text-stone-400 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/25"
                >
            </div>
        </div>

        <x-ui.button
            type="button"
            variant="secondary"
            class="md:hidden"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open.toString()"
            aria-controls="leads-filter-panel"
        >
            <x-ui.icon name="funnel" class="size-4" />
            {{ __('crm.filters.toggle') }}
            @if ($panelCount > 0)
                <span class="rounded-full bg-brand-600 px-1.5 text-xs text-white">{{ $panelCount }}</span>
            @endif
        </x-ui.button>

        <x-ui.button type="submit" variant="secondary" class="max-md:hidden">{{ __('crm.filters.apply') }}</x-ui.button>
    </div>

    <div
        id="leads-filter-panel"
        class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4"
        x-bind:class="{ 'max-md:hidden': ! open }"
    >
        @if ($websiteNames !== [])
            <x-ui.select
                name="website"
                :label="__('crm.filters.website')"
                :options="['' => __('crm.filters.all_websites')] + $websiteNames"
                :value="$filters->websiteId"
            />
        @endif

        @if (count($formNames) > 1 || $filters->formId !== null)
            <x-ui.select
                name="form"
                :label="__('crm.filters.form')"
                :options="['' => __('crm.filters.all_forms')] + $formNames"
                :value="$filters->formId"
            />
        @endif

        @if ($serviceNames !== [])
            <x-ui.select
                name="service"
                :label="__('crm.filters.service')"
                :options="['' => __('crm.filters.all_services')] + $serviceNames"
                :value="$filters->serviceId"
            />
        @endif

        @if ($tags->isNotEmpty())
            <x-ui.select
                name="tag"
                :label="__('crm.filters.tag')"
                :options="['' => __('crm.filters.all_tags')] + $tags->pluck('name', 'id')->all()"
                :value="$filters->tagId"
            />
        @endif

        <x-ui.select
            name="source"
            :label="__('crm.details.source')"
            :options="['' => __('crm.filters.all_sources')] + \App\Modules\Crm\Enums\LeadSource::options()"
            :value="$filters->source"
        />
        <x-ui.select
            name="priority"
            :label="__('crm.details.priority')"
            :options="['' => __('crm.filters.all_priorities')] + \App\Modules\Crm\Enums\LeadPriority::options()"
            :value="$filters->priority"
        />

        <x-ui.input type="date" name="from" :label="__('crm.filters.from')" :value="$filters->from?->toDateString()" />
        <x-ui.input type="date" name="to" :label="__('crm.filters.to')" :value="$filters->to?->toDateString()" />

        <div class="flex items-center gap-3 sm:col-span-2 md:hidden">
            <x-ui.button type="submit" class="flex-1">{{ __('crm.filters.apply') }}</x-ui.button>
        </div>
    </div>

    @if ($filters->narrowsBesidesStatus())
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
            @if ($filters->formId !== null)
                <a href="{{ route('exports.forms.show', $filters->formId) }}" class="font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" data-leads="export-form">{{ __('crm.filters.export_form') }}</a>
            @endif
            <a href="{{ $clearUrl }}" class="font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600" data-leads="clear-filters">{{ __('crm.filters.clear') }}</a>
        </p>
    @endif
</form>
