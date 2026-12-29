{{--
    The spam folder (P3-08): submissions held as possible spam, newest first. Each shows
    why it was held, where it came from and what the visitor wrote, with "Not spam"
    (makes the lead and sends its alerts), delete, and blocking its email or IP. The
    block list follows, with an email to block by hand. Visitor text gets dir="auto";
    emails and phone numbers are isolated left to right.
--}}
<x-layouts::app help="spam"
    :title="__('crm.spam.title')"
    :breadcrumbs="[['label' => __('crm.title'), 'url' => route('leads.index')], ['label' => __('crm.spam.title')]]"
>
    @include('leads.partials.crm-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __('crm.spam.intro', ['days' => $purgeDays]) }}</p>

    @if ($submissions->isEmpty())
        <x-ui.empty-state icon="inbox" :title="__('crm.spam.empty_title')" :description="__('crm.spam.empty_body')" />
    @else
        <div x-data="{ deleteUrl: '' }">
            <ul class="flex flex-col gap-3" aria-label="{{ __('crm.spam.list') }}" data-spam="list">
                @foreach ($submissions as $submission)
                    @php
                        $visitorName = \App\Modules\Crm\Services\SpamFolder::answer($submission, 'name');
                        $visitorEmail = \App\Modules\Crm\Services\SpamFolder::answer($submission, 'email');
                        $visitorPhone = \App\Modules\Crm\Services\SpamFolder::answer($submission, 'phone');
                        $message = \App\Modules\Crm\Services\SpamFolder::answer($submission, 'message');
                        $websiteName = $submission->website_id !== null ? ($websiteNames[$submission->website_id] ?? __('crm.removed_website')) : null;
                    @endphp

                    <li class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-4 shadow-xs" data-spam-item="{{ $submission->id }}">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="font-medium text-stone-900" dir="auto">{{ $visitorName ?? __('crm.spam.no_name') }}</span>
                            @if ($submission->spam_reason !== null)
                                <x-ui.badge color="amber">{{ $submission->spam_reason->label() }}</x-ui.badge>
                            @endif
                            <x-ui.badge :color="$submission->form_type->color()">{{ $submission->form_type->label() }}</x-ui.badge>
                            <span class="ms-auto text-xs text-stone-500">
                                <time datetime="{{ $submission->created_at?->toIso8601String() }}" title="{{ $format->dateTime($submission->created_at ?? now()) }}">{{ $format->relative($submission->created_at ?? now()) }}</time>
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-stone-600">
                            @if ($visitorEmail !== null)
                                <bdi dir="ltr" class="break-all">{{ $visitorEmail }}</bdi>
                            @endif
                            @if ($visitorPhone !== null)
                                <bdi dir="ltr">{{ $visitorPhone }}</bdi>
                            @endif
                            @if ($websiteName !== null)
                                <span dir="auto">{{ $websiteName }}</span>
                            @endif
                        </div>

                        @if ($message !== null)
                            <p class="line-clamp-3 text-sm break-words whitespace-pre-line text-stone-800" dir="auto">{{ $message }}</p>
                        @endif

                        <details class="group text-sm">
                            <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                                <x-ui.icon name="chevron-down" class="size-4 group-open:rotate-180" />
                                {{ __('crm.spam.all_answers') }}
                            </summary>
                            <dl class="mt-2 divide-y divide-stone-100 rounded-lg border border-stone-200 px-3">
                                @foreach ($submission->answers as $answer)
                                    <div class="flex flex-col gap-0.5 py-2 sm:grid sm:grid-cols-3 sm:gap-4">
                                        <dt class="font-medium text-stone-500" dir="auto">{{ $answer['label'] !== '' ? $answer['label'] : \Illuminate\Support\Str::headline($answer['key']) }}</dt>
                                        <dd class="break-words whitespace-pre-line text-stone-900 sm:col-span-2" dir="auto">{{ \App\Modules\Crm\Services\AnswerText::format($answer['value']) ?? __('crm.show.not_given') }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </details>

                        <div class="flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3">
                            <form method="POST" action="{{ route('spam.update', $submission) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" size="sm" icon="check-circle">{{ __('crm.spam.not_spam') }}</x-ui.button>
                            </form>

                            @if ($visitorEmail !== null)
                                <form method="POST" action="{{ route('spam-blocks.store') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="email">
                                    <input type="hidden" name="submission" value="{{ $submission->id }}">
                                    <x-ui.button type="submit" size="sm" variant="secondary">{{ __('crm.spam.block_email') }}</x-ui.button>
                                </form>
                            @endif

                            @if ($submission->ip_hash !== null)
                                <form method="POST" action="{{ route('spam-blocks.store') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="ip">
                                    <input type="hidden" name="submission" value="{{ $submission->id }}">
                                    <x-ui.button type="submit" size="sm" variant="secondary">{{ __('crm.spam.block_ip') }}</x-ui.button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('spam.destroy', $submission) }}" class="ms-auto">
                                @csrf
                                @method('DELETE')
                                <x-ui.button
                                    type="submit"
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    class="text-red-700"
                                    x-on:click.prevent="deleteUrl = $el.form.action; $dispatch('open-modal', 'delete-spam')"
                                >{{ __('crm.spam.delete') }}</x-ui.button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            <x-ui.modal name="delete-spam" :title="__('crm.spam.delete_title')" max-width="sm">
                <p>{{ __('crm.spam.delete_body') }}</p>

                <form method="POST" x-bind:action="deleteUrl" id="delete-spam-form">
                    @csrf
                    @method('DELETE')
                </form>

                <x-slot:footer>
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'delete-spam')">{{ __('crm.spam.keep') }}</x-ui.button>
                    <x-ui.button variant="danger" type="submit" form="delete-spam-form">{{ __('crm.spam.delete') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.modal>
        </div>

        {{ $submissions->links() }}
    @endif

    <x-ui.card :title="__('crm.spam.blocks_title')" :description="__('crm.spam.blocks_intro')">
        <div class="flex flex-col gap-4">
            <form method="POST" action="{{ route('spam-blocks.store') }}" class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end" data-spam="block-email">
                @csrf
                <input type="hidden" name="type" value="email">
                <x-ui.input type="email" name="email" :label="__('crm.spam.block_email_field')" dir="ltr" autocomplete="off" maxlength="255" />
                <x-ui.button type="submit" variant="secondary">{{ __('crm.spam.block') }}</x-ui.button>
            </form>
            <x-ui.error for="submission" />

            @if ($blocks->isEmpty())
                <p class="text-sm text-stone-500">{{ __('crm.spam.no_blocks') }}</p>
            @else
                <ul class="flex flex-col divide-y divide-stone-100" data-spam="blocks">
                    @foreach ($blocks as $block)
                        <li class="flex flex-wrap items-center gap-3 py-2 text-sm">
                            <x-ui.badge>{{ $block->type->label() }}</x-ui.badge>
                            <bdi dir="ltr" class="break-all text-stone-900">{{ $block->displayValue() }}</bdi>
                            <span class="text-xs text-stone-500">{{ $format->date($block->created_at ?? now()) }}</span>
                            <form method="POST" action="{{ route('spam-blocks.destroy', $block) }}" class="ms-auto">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" size="sm" variant="ghost">{{ __('crm.spam.unblock') }}</x-ui.button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-ui.card>
</x-layouts::app>
