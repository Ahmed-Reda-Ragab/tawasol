{{--
    Owner dashboard navigation (roadmap P0-08). An item whose screen does not exist yet shows as "soon".
    $newLeadsCount and $requestedAppointmentsCount come from the Crm module's view composer (CrmServiceProvider).
    The website switcher on top has its own composer in the Sites module (P4-08).
--}}
@php($newLeads = $newLeadsCount ?? 0)
@php($requestedAppointments = $requestedAppointmentsCount ?? 0)

@include('partials.app.website-switcher')

@include('partials.nav-list', [
    'label' => __('nav.main'),
    'variant' => 'app',
    'items' => [
        ['route' => 'dashboard', 'active' => 'dashboard', 'label' => __('nav.dashboard'), 'icon' => 'home'],
        ['route' => 'websites.index', 'active' => 'websites.*', 'label' => __('nav.websites'), 'icon' => 'globe'],
        [
            'route' => 'leads.index',
            'active' => ['leads.*', 'contacts.*', 'tags.*', 'spam.*', 'reviews.*'],
            'label' => __('nav.leads'),
            'icon' => 'inbox',
            'badge' => $newLeads > 0 ? ($newLeads > 99 ? '99+' : (string) $newLeads) : null,
            'badge_label' => __('crm.new_count', ['count' => $newLeads]),
        ],
        [
            'route' => 'appointments.index',
            'active' => 'appointments.*',
            'label' => __('nav.appointments'),
            'icon' => 'calendar',
            'badge' => $requestedAppointments > 0 ? ($requestedAppointments > 99 ? '99+' : (string) $requestedAppointments) : null,
            'badge_label' => __('appointments.waiting_count', ['count' => $requestedAppointments]),
        ],
        ['route' => 'profile.edit', 'active' => 'profile.*', 'label' => __('nav.profile'), 'icon' => 'user'],
        ['route' => 'services.index', 'active' => 'services.*', 'label' => __('nav.services'), 'icon' => 'briefcase'],
        ['route' => 'billing.index', 'active' => 'billing.*', 'label' => __('nav.billing'), 'icon' => 'credit-card'],
        ['route' => 'settings.account', 'active' => 'settings.*', 'label' => __('nav.settings'), 'icon' => 'cog'],
    ],
])
