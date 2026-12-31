{{--
    The pipeline board (P3-02): a column per status, in reading order (right to
    left in Arabic), scrolling sideways on phones one column at a time. Cards
    move by native drag and drop or by their "Move to" control; Won asks for the
    value and Lost for the reason in a modal first. The move shows at once and
    is rolled back if the server refuses it; a live region says what happened.
    The leads list's filters apply, except the status.
--}}
<x-layouts::app help="forms-leads"
    :title="__('crm.board.title')"
    :breadcrumbs="[['label' => __('crm.title'), 'url' => route('leads.index')], ['label' => __('crm.board.title')]]"
    wide
>
    <x-slot:actions>
        @include('leads.partials.view-switch', ['current' => 'board'])
        <x-ui.button :href="route('tags.index')" variant="secondary" icon="tag">{{ __('crm.tags.manage') }}</x-ui.button>
    </x-slot:actions>

    @include('leads.partials.crm-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __('crm.board.intro') }}</p>

    @if (! $hasLeads)
        <x-ui.empty-state icon="inbox" :title="__('crm.empty.title')" :description="__('crm.empty.body')" />
    @else
        @include('leads.partials.filters', ['action' => route('leads.board'), 'keepStatus' => false])

        <div
            x-data="leadBoard({
                statuses: @js(collect($statuses)->mapWithKeys(static fn ($status): array => [$status->value => $status->label()])->all()),
                messages: @js([
                    'won' => __('crm.outcome.won_intro'),
                    'lost' => __('crm.outcome.lost_intro'),
                    'failed' => __('crm.board.failed'),
                ]),
            })"
            class="flex min-w-0 flex-col gap-3"
            data-board
        >
            <p class="sr-only" aria-live="polite" x-text="announcement"></p>

            <div x-show="error !== ''" x-cloak role="alert" class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <x-ui.icon name="warning" class="size-5" />
                <p class="flex-1" x-text="error"></p>
                <button type="button" x-on:click="error = ''" class="-m-1 rounded p-1 opacity-70 hover:opacity-100 focus-visible:outline-2 focus-visible:outline-current">
                    <span class="sr-only">{{ __('ui.dismiss') }}</span>
                    <x-ui.icon name="x" class="size-4" />
                </button>
            </div>

            <div class="relative -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0 lg:snap-none" data-board="columns">
                @foreach ($statuses as $status)
                    @php
                        $column = $columns[$status->value];
                        $count = $statusCounts[$status->value] ?? 0;
                    @endphp

                    <section
                        aria-labelledby="column-{{ $status->value }}"
                        data-column="{{ $status->value }}"
                        x-on:dragover.prevent="dragOver(@js($status->value))"
                        x-on:dragleave="dragLeave($event, @js($status->value))"
                        x-on:drop.prevent="drop($event, @js($status->value))"
                        x-bind:class="{ 'border-brand-500 bg-brand-50': overStatus === @js($status->value) }"
                        class="flex w-[85vw] max-w-80 shrink-0 snap-start flex-col rounded-xl border border-stone-200 bg-stone-100/60 sm:w-72"
                    >
                        <header class="flex items-center justify-between gap-2 px-3 pt-3 pb-2">
                            <h2 id="column-{{ $status->value }}" class="flex items-center gap-2 text-sm font-semibold text-stone-800">
                                <x-ui.badge :color="$status->color()">{{ $status->label() }}</x-ui.badge>
                                <span class="sr-only">:</span>
                                <span class="text-stone-500" data-column-count>{{ $count }}</span>
                            </h2>
                        </header>

                        <ol class="flex min-h-24 flex-1 flex-col gap-2 px-2 pb-2" data-column-list>
                            @foreach ($column as $lead)
                                @include('leads.partials.board-card')
                            @endforeach
                        </ol>

                        <p data-column-empty class="px-3 pb-3 text-sm text-stone-500" @if ($column->isNotEmpty()) hidden @endif>{{ __('crm.board.empty_column') }}</p>

                        @if ($count > $columnLimit)
                            <a href="{{ route('leads.index', $filters->query(['status' => $status->value])) }}" class="px-3 pb-3 text-sm font-medium text-brand-700 hover:underline">
                                {{ __('crm.board.see_all', ['count' => $format->number($count)]) }}
                            </a>
                        @endif
                    </section>
                @endforeach
            </div>

            <x-ui.modal name="lead-outcome" :title="__('crm.outcome.title')" x-on:close="cancelOutcome()">
                <form id="lead-outcome-form" x-ref="outcomeForm" class="flex flex-col gap-4" x-on:submit.prevent="confirmOutcome($event.target)">
                    <p x-text="outcomeIntro"></p>

                    <div x-show="outcomeStatus === 'won'">
                        <x-ui.input
                            name="value"
                            id="outcome-value"
                            :label="__('crm.outcome.value_in', ['currency' => $currency])"
                            :hint="__('crm.outcome.value_hint')"
                            inputmode="decimal"
                            autocomplete="off"
                            dir="ltr"
                            x-bind:disabled="outcomeStatus !== 'won'"
                        />
                    </div>

                    <div x-show="outcomeStatus === 'lost'" class="flex flex-col gap-4">
                        <x-ui.select
                            name="lost_reason_code"
                            id="outcome-reason-code"
                            :label="__('crm.outcome.reason')"
                            :options="['' => __('crm.outcome.no_reason')] + \App\Modules\Crm\Enums\LostReason::options()"
                            x-bind:disabled="outcomeStatus !== 'lost'"
                        />
                        <x-ui.textarea
                            name="lost_reason"
                            id="outcome-reason"
                            :label="__('crm.outcome.reason_details')"
                            :hint="__('crm.outcome.reason_hint')"
                            rows="3"
                            maxlength="{{ \App\Modules\Crm\Http\Requests\UpdateLeadRequest::LOST_REASON_MAX_LENGTH }}"
                            dir="auto"
                            x-bind:disabled="outcomeStatus !== 'lost'"
                        />
                    </div>
                </form>

                <x-slot:footer>
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'lead-outcome')">{{ __('crm.outcome.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" form="lead-outcome-form">{{ __('crm.outcome.confirm') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.modal>
        </div>
    @endif
</x-layouts::app>
