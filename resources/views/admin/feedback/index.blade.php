{{--
    Feedback from the in-app button (P2-16), newest first, filtered by category. Each item
    shows who sent it, from which workspace and page. Owner text gets dir="auto"; emails and
    page addresses are isolated left to right.
--}}
<x-layouts::admin :title="__('nav.admin.feedback')">
    <nav aria-label="{{ __('beta.feedback.filter') }}" class="flex flex-wrap gap-2">
        @foreach ([\App\Modules\Platform\Http\Controllers\Admin\FeedbackController::ALL, ...array_keys($categories)] as $key)
            @php($isCurrent = $filter === $key)
            <a
                href="{{ route('admin.feedback.index', $key === \App\Modules\Platform\Http\Controllers\Admin\FeedbackController::ALL ? [] : ['category' => $key]) }}"
                @if ($isCurrent) aria-current="page" @endif
                @class([
                    'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-600',
                    'border-brand-600 bg-brand-50 text-brand-700' => $isCurrent,
                    'border-stone-300 bg-white text-stone-700 hover:bg-stone-50' => ! $isCurrent,
                ])
            >
                {{ $categories[$key] ?? __('beta.feedback.all') }}
            </a>
        @endforeach
    </nav>

    @if ($feedback->isEmpty())
        <x-ui.empty-state icon="chat" :title="__('beta.feedback.empty')" />
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($feedback as $item)
                <li class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <x-ui.badge :color="$item->category->color()">{{ $item->category->label() }}</x-ui.badge>
                        <span class="font-semibold text-stone-900"><bdi>{{ $workspaceNames[$item->workspace_id] ?? __('beta.feedback.workspace_gone') }}</bdi></span>
                        <time class="ms-auto text-stone-500" datetime="{{ $item->created_at?->toIso8601String() }}" title="{{ $format->dateTime($item->created_at ?? now()) }}">{{ $format->relative($item->created_at ?? now()) }}</time>
                    </div>

                    <p dir="auto" class="whitespace-pre-line text-sm text-stone-700">{{ $item->message }}</p>

                    <dl class="flex flex-wrap gap-x-6 gap-y-1 text-xs text-stone-500">
                        <div class="flex gap-1">
                            <dt>{{ __('beta.feedback.from') }}</dt>
                            <dd>
                                @if ($item->user)
                                    <bdi>{{ $item->user->name }}</bdi> <span dir="ltr">&lt;{{ $item->user->email }}&gt;</span>
                                @else
                                    {{ __('beta.feedback.user_gone') }}
                                @endif
                            </dd>
                        </div>
                        @if (filled($item->url))
                            <div class="flex min-w-0 gap-1">
                                <dt>{{ __('beta.feedback.page') }}</dt>
                                <dd dir="ltr" class="truncate">{{ $item->url }}</dd>
                            </div>
                        @endif
                        <div class="flex gap-1">
                            <dt>{{ __('beta.feedback.language') }}</dt>
                            <dd>{{ \App\Enums\Locale::tryFrom($item->locale)?->nativeName() ?? $item->locale }}</dd>
                        </div>
                    </dl>
                </li>
            @endforeach
        </ul>

        {{ $feedback->links() }}
    @endif
</x-layouts::admin>
