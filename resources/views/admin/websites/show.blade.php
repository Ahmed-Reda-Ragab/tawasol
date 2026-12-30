{{--
    One website for staff (P1-20): where it is, whose it is, its status, the suspend or
    lift form (a reason is required and audited), its abuse reports and its audit history.
--}}
<x-layouts::admin
    :title="$website->name"
    :breadcrumbs="[['label' => __('nav.admin.websites'), 'url' => route('admin.websites.index')], ['label' => $website->name]]"
>
    <div class="flex flex-wrap items-center gap-2 text-sm text-stone-600">
        <x-ui.badge :color="$website->statusColor">{{ $website->statusLabel }}</x-ui.badge>
        @if ($website->isDeleted())
            <x-ui.badge color="stone">{{ __('admin.websites.deleted') }}</x-ui.badge>
        @endif
        <a href="{{ $website->url }}" target="_blank" rel="noopener noreferrer" dir="ltr" class="font-medium text-brand-700 hover:underline">{{ $website->host }}<span class="sr-only"> {{ __('admin.new_tab') }}</span></a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <x-ui.card :title="__('admin.websites.details')" class="lg:col-span-2">
            <dl class="grid gap-x-6 gap-y-4 p-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-stone-500">{{ __('admin.websites.workspace') }}</dt>
                    <dd class="mt-1 font-medium text-stone-900"><bdi>{{ $workspace?->name ?? __('admin.websites.workspace_deleted') }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('admin.workspaces.owner') }}</dt>
                    <dd class="mt-1 flex flex-col">
                        @if ($owner)
                            <bdi class="font-medium text-stone-900">{{ $owner->name }}</bdi>
                            <span dir="ltr" class="text-start text-stone-600">{{ $owner->email }}</span>
                            <span class="mt-1">
                                <x-ui.badge :color="$owner->email_verified_at ? 'green' : 'amber'">{{ $owner->email_verified_at ? __('admin.users.verified') : __('admin.users.unverified') }}</x-ui.badge>
                            </span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('admin.websites.languages') }}</dt>
                    <dd class="mt-1 text-stone-900">{{ collect($website->languages)->map(fn (string $code): string => \App\Enums\Locale::tryFrom($code)?->nativeName() ?? $code)->implode('، ') }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('admin.websites.created') }}</dt>
                    <dd class="mt-1 text-stone-900">{{ $format->dateTime($website->createdAt) }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('admin.websites.published') }}</dt>
                    <dd class="mt-1 text-stone-900">
                        @if ($website->publishedVersion !== null && $website->publishedAt !== null)
                            {{ __('admin.websites.version', ['number' => $format->number($website->publishedVersion), 'date' => $format->dateTime($website->publishedAt)]) }}
                        @else
                            {{ __('admin.websites.never_published') }}
                        @endif
                    </dd>
                </div>
                @if ($website->isDeleted())
                    <div>
                        <dt class="text-stone-500">{{ __('admin.websites.deleted') }}</dt>
                        <dd class="mt-1 text-stone-900">{{ $format->dateTime($website->deletedAt) }}</dd>
                    </div>
                @endif
                @if ($website->isSuspended())
                    <div class="sm:col-span-2">
                        <dt class="text-stone-500">{{ __('admin.websites.suspended_since') }}</dt>
                        <dd class="mt-1 text-stone-900">
                            {{ $website->suspendedAt ? $format->dateTime($website->suspendedAt) : '—' }}
                            @if (filled($website->suspendedReason))
                                <span class="mt-1 block text-stone-600" dir="auto">{{ $website->suspendedReason }}</span>
                            @endif
                            @if (filled($website->suspendedMessage))
                                <span class="mt-1 block text-stone-600">{{ __('admin.websites.owner_message') }}: <bdi>{{ $website->suspendedMessage }}</bdi></span>
                            @endif
                        </dd>
                    </div>
                @endif
            </dl>
        </x-ui.card>

        <x-ui.card id="suspension" :title="$website->isSuspended() ? __('admin.websites.lift_title') : __('admin.websites.suspend_title')" :description="$website->isSuspended() ? __('admin.websites.lift_intro') : __('admin.websites.suspend_intro')">
            <div class="p-5">
                @if ($website->isDeleted() && ! $website->isSuspended())
                    <p class="text-sm text-stone-600">{{ __('admin.websites.deleted_notice') }}</p>
                @else
                    <form method="POST" action="{{ route('admin.websites.suspension.'.($website->isSuspended() ? 'destroy' : 'store'), $website->id) }}" class="flex flex-col gap-4">
                        @csrf
                        @if ($website->isSuspended())
                            @method('DELETE')
                        @endif

                        <x-ui.textarea name="reason" :label="__('admin.websites.reason')" :hint="__('admin.websites.reason_hint')" rows="3" dir="auto" required maxlength="255" />
                        @unless ($website->isSuspended())
                            <x-ui.textarea name="owner_message" :label="__('admin.websites.owner_message')" :hint="__('admin.websites.owner_message_hint')" rows="3" dir="auto" required maxlength="500" />
                        @endunless

                        <div>
                            @if ($website->isSuspended())
                                <x-ui.button type="submit" variant="secondary">{{ __('admin.websites.lift') }}</x-ui.button>
                            @else
                                <x-ui.button type="submit" variant="danger">{{ __('admin.websites.suspend') }}</x-ui.button>
                            @endif
                        </div>
                    </form>
                @endif
            </div>
        </x-ui.card>
    </div>

    <x-ui.card :title="__('admin.websites.reports')">
        @if ($reports->isEmpty())
            <p class="p-5 text-sm text-stone-500">{{ __('admin.websites.no_reports') }}</p>
        @else
            <ul class="divide-y divide-stone-100">
                @foreach ($reports as $report)
                    <li class="flex flex-col gap-1 px-5 py-4 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :color="$report->status->color()">{{ $report->status->label() }}</x-ui.badge>
                            <span class="font-medium text-stone-900">{{ $report->reason->label() }}</span>
                            <time class="text-stone-500" datetime="{{ $report->created_at?->toIso8601String() }}">{{ $format->dateTime($report->created_at ?? now()) }}</time>
                        </div>
                        @if (filled($report->details))
                            <p dir="auto" class="whitespace-pre-line text-stone-700">{{ $report->details }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    <x-ui.card :title="__('admin.audit.title')">
        @if ($history->isEmpty())
            <p class="p-5 text-sm text-stone-500">{{ __('admin.audit.empty') }}</p>
        @else
            <ol class="divide-y divide-stone-100">
                @foreach ($history as $entry)
                    <li class="flex flex-col gap-1 px-5 py-4 text-sm">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="font-medium text-stone-900">{{ __('admin.audit.actions.'.str_replace('.', '_', $entry->action)) }}</span>
                            <span class="text-stone-500">{{ __('admin.audit.by', ['name' => $entry->actor->name ?? __('admin.audit.former_staff')]) }}</span>
                            <time class="text-stone-500" datetime="{{ $entry->created_at->toIso8601String() }}">{{ $format->dateTime($entry->created_at) }}</time>
                        </div>
                        @if (filled($entry->reason))
                            <p dir="auto" class="text-stone-700">{{ $entry->reason }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </x-ui.card>
</x-layouts::admin>
