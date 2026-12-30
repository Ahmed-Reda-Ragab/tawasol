{{--
    Platform admin navigation (roadmap P0-14).
    $openAbuseReports comes from the Platform module's view composer (PlatformServiceProvider).
--}}
@php($openReports = $openAbuseReports ?? 0)

@include('partials.nav-list', [
    'label' => __('nav.admin.main'),
    'variant' => 'admin',
    'items' => [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => __('nav.admin.overview'), 'icon' => 'chart'],
        ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'label' => __('nav.admin.users'), 'icon' => 'users'],
        ['route' => 'admin.workspaces.index', 'active' => 'admin.workspaces.*', 'label' => __('nav.admin.workspaces'), 'icon' => 'building'],
        ['route' => 'admin.websites.index', 'active' => 'admin.websites.*', 'label' => __('nav.admin.websites'), 'icon' => 'globe'],
        ['route' => 'admin.directory.index', 'active' => 'admin.directory.*', 'label' => __('nav.admin.directory'), 'icon' => 'search'],
        ['route' => 'admin.billing.index', 'active' => 'admin.billing.*', 'label' => __('nav.admin.billing'), 'icon' => 'credit-card'],
        [
            'route' => 'admin.abuse-reports.index',
            'active' => 'admin.abuse-reports.*',
            'label' => __('nav.admin.abuse_reports'),
            'icon' => 'shield',
            'badge' => $openReports > 0 ? ($openReports > 99 ? '99+' : (string) $openReports) : null,
            'badge_label' => __('admin.abuse_reports.open_count', ['count' => $openReports]),
        ],
        ['route' => 'admin.invites.index', 'active' => 'admin.invites.*', 'label' => __('nav.admin.invites'), 'icon' => 'envelope'],
        ['route' => 'admin.waitlist.index', 'active' => 'admin.waitlist.*', 'label' => __('nav.admin.waitlist'), 'icon' => 'clock'],
        ['route' => 'admin.feedback.index', 'active' => 'admin.feedback.*', 'label' => __('nav.admin.feedback'), 'icon' => 'chat'],
    ],
])

@if (\Illuminate\Support\Facades\Route::has('dashboard'))
    <div class="border-t border-white/10 px-3 py-4">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-stone-300 hover:bg-white/5 hover:text-white">
            <x-ui.icon name="chevron-start" class="size-4" />
            {{ __('nav.admin.back_to_dashboard') }}
        </a>
    </div>
@endif
