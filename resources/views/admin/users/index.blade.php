<x-layouts::admin :title="__('nav.admin.users')">
    @include('partials.admin.search', ['label' => __('admin.users.search')])

    @if ($users->isEmpty())
        <x-ui.empty-state icon="users" :title="__('admin.no_results')" />
    @else
        <x-ui.table :caption="__('nav.admin.users')">
            <x-slot:head>
                <x-ui.table.th>{{ __('validation.attributes.name') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('validation.attributes.email') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.users.status') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('admin.joined') }}</x-ui.table.th>
            </x-slot:head>

            @foreach ($users as $user)
                <tr>
                    <x-ui.table.td class="font-medium text-stone-900"><bdi>{{ $user->name }}</bdi></x-ui.table.td>
                    <x-ui.table.td dir="ltr" class="text-start">{{ $user->email }}</x-ui.table.td>
                    <x-ui.table.td>
                        <div class="flex flex-wrap gap-1">
                            <x-ui.badge :color="$user->email_verified_at ? 'green' : 'amber'">{{ $user->email_verified_at ? __('admin.users.verified') : __('admin.users.unverified') }}</x-ui.badge>
                            @if ($user->is_staff)
                                <x-ui.badge color="brand">{{ __('admin.users.staff') }}</x-ui.badge>
                            @endif
                            @if ($user->hasEnabledTwoFactorAuthentication())
                                <x-ui.badge color="blue">{{ __('admin.users.two_factor') }}</x-ui.badge>
                            @endif
                        </div>
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">{{ $format->date($user->created_at ?? now()) }}</x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>

        {{ $users->links() }}
    @endif
</x-layouts::admin>
