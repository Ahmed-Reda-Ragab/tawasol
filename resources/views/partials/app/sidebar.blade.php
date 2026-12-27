{{-- Owner dashboard navigation (roadmap P0-08). Screens arrive in Phase 1; until then items show as "soon". --}}
@include('partials.nav-list', [
    'label' => __('nav.main'),
    'variant' => 'app',
    'items' => [
        ['route' => 'dashboard', 'active' => 'dashboard', 'label' => __('nav.dashboard'), 'icon' => 'home'],
        ['route' => 'websites.index', 'active' => 'websites.*', 'label' => __('nav.websites'), 'icon' => 'globe'],
        ['route' => 'leads.index', 'active' => 'leads.*', 'label' => __('nav.leads'), 'icon' => 'inbox'],
        ['route' => 'profile.edit', 'active' => 'profile.*', 'label' => __('nav.profile'), 'icon' => 'user'],
        ['route' => 'services.index', 'active' => 'services.*', 'label' => __('nav.services'), 'icon' => 'briefcase'],
        ['route' => 'settings.account', 'active' => 'settings.*', 'label' => __('nav.settings'), 'icon' => 'cog'],
    ],
])
