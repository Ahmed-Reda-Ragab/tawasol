{{--
    Top bar of the dashboard and admin shells. Expects the shell's Alpine state (sidebarOpen).
    $feedback: show the feedback button (the dashboard, P2-16).
--}}
<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
    <button
        type="button"
        class="-ms-2 rounded-md p-2 text-stone-600 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600 lg:hidden"
        aria-controls="sidebar"
        aria-expanded="false"
        x-bind:aria-expanded="sidebarOpen.toString()"
        x-on:click="sidebarOpen = true"
    >
        <span class="sr-only">{{ __('ui.open_menu') }}</span>
        <x-ui.icon name="menu" class="size-6" />
    </button>

    <div class="flex-1"></div>

    @if ($feedback ?? false)
        @include('partials.app.feedback-button')
    @endif

    @include('partials.locale-switcher')

    @auth
        <a href="{{ route('settings.account') }}" class="hidden rounded-md px-2 py-1 text-sm text-stone-600 hover:bg-stone-100 hover:text-stone-900 focus-visible:outline-2 focus-visible:outline-brand-600 sm:inline">{{ auth()->user()->name }}</a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="rounded-md px-2 py-1 text-sm font-medium text-stone-700 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-brand-600"
            >{{ __('auth.logout') }}</button>
        </form>
    @endauth
</header>
