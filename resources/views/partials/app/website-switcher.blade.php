{{--
    The website switcher at the top of the dashboard's sidebar (P4-08): the website the owner
    is working on, the workspace's other websites to switch to (remembered in the session),
    and "create another website" while the plan allows one, else the way to a higher plan.
    $switcher comes from the Sites module's view composer (SitesServiceProvider):
    ['websites' => Collection<Website>, 'current' => ?Website, 'canCreate' => bool], or null.
--}}
@if ($switcher ?? null)
    <div
        class="relative border-b border-stone-200 px-3 py-3"
        x-data="{ open: false }"
        x-on:click.outside="open = false"
        x-on:keydown.escape="open = false"
        data-website-switcher
    >
        @if ($switcher['current'])
            <button
                type="button"
                class="flex w-full items-center gap-3 rounded-lg border border-stone-200 bg-white px-3 py-2 text-start text-sm shadow-xs hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-brand-600"
                aria-controls="website-switcher-menu"
                aria-expanded="false"
                x-bind:aria-expanded="open.toString()"
                x-on:click="open = ! open"
            >
                <x-ui.icon name="globe" class="size-5 shrink-0 text-stone-500" />
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="text-xs text-stone-500">{{ __('websites.switcher.label') }}</span>
                    <span class="truncate font-medium text-stone-900" dir="auto">{{ $switcher['current']->name }}</span>
                </span>
                <x-ui.icon name="chevron-down" class="size-4 shrink-0 text-stone-500" />
            </button>

            <div
                id="website-switcher-menu"
                x-cloak
                x-show="open"
                x-transition.opacity
                class="absolute inset-x-3 top-full z-10 mt-1 flex flex-col rounded-lg border border-stone-200 bg-white py-1 shadow-lg"
            >
                <form method="POST" action="{{ route('websites.current.update') }}" class="flex flex-col">
                    @csrf
                    @method('PUT')
                    <p class="px-3 py-1.5 text-xs font-medium text-stone-500">{{ __('websites.switcher.list') }}</p>
                    @foreach ($switcher['websites'] as $website)
                        @php($isCurrent = $website->is($switcher['current']))
                        <button
                            type="submit"
                            name="website"
                            value="{{ $website->id }}"
                            @if ($isCurrent) aria-current="true" @endif
                            @class([
                                'flex items-center gap-2 px-3 py-2 text-start text-sm hover:bg-stone-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600',
                                'font-medium text-brand-700' => $isCurrent,
                                'text-stone-700' => ! $isCurrent,
                            ])
                        >
                            <span class="min-w-0 flex-1 truncate" dir="auto">{{ $website->name }}</span>
                            @if ($isCurrent)
                                <x-ui.icon name="check-circle" class="size-4 shrink-0" />
                            @endif
                        </button>
                    @endforeach
                </form>

                <div class="mt-1 border-t border-stone-100 pt-1">
                    @if ($switcher['canCreate'])
                        <a href="{{ route('websites.create') }}" class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-brand-700 hover:bg-stone-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600">
                            <x-ui.icon name="plus" class="size-4" />
                            {{ __('websites.switcher.create') }}
                        </a>
                    @else
                        <a href="{{ route('billing.plans.index') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-stone-600 hover:bg-stone-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600" data-switcher-upgrade>
                            <x-ui.icon name="lock" class="size-4" />
                            {{ __('websites.switcher.upgrade') }}
                        </a>
                    @endif
                </div>
            </div>
        @elseif ($switcher['canCreate'])
            <a href="{{ route('websites.create') }}" class="flex items-center gap-2 rounded-lg border border-dashed border-stone-300 px-3 py-2 text-sm font-medium text-brand-700 hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-brand-600">
                <x-ui.icon name="plus" class="size-4" />
                {{ __('websites.switcher.create_first') }}
            </a>
        @endif
    </div>
@endif
