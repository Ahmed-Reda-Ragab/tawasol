{{--
    Local UI kit (/ui-kit, UiKitController): every shared component in the current language.
    When you add or change a component in components/ui or components/form, show it here too.
--}}
@php
    $sections = ['colors', 'typography', 'buttons', 'badges', 'forms', 'locale_fields', 'tabs', 'cards', 'table', 'empty_state', 'modal', 'icons', 'formatting'];

    $brandSwatches = [
        '50' => 'bg-brand-50', '100' => 'bg-brand-100', '200' => 'bg-brand-200', '300' => 'bg-brand-300',
        '400' => 'bg-brand-400', '500' => 'bg-brand-500', '600' => 'bg-brand-600', '700' => 'bg-brand-700',
        '800' => 'bg-brand-800', '900' => 'bg-brand-900', '950' => 'bg-brand-950',
    ];

    $badgeColors = ['stone' => 'draft', 'brand' => 'new', 'blue' => 'contacted', 'amber' => 'pending', 'green' => 'won', 'red' => 'lost'];
    $statusColors = ['new' => 'brand', 'contacted' => 'blue', 'won' => 'green', 'lost' => 'red'];

    // Keep in step with the names in components/ui/icon.blade.php.
    $iconNames = ['home', 'globe', 'inbox', 'user', 'users', 'briefcase', 'cog', 'building', 'chart', 'menu', 'x', 'plus', 'language', 'check-circle', 'warning', 'info', 'chevron-down', 'chevron-start', 'chevron-end'];
@endphp

<x-layouts::app :title="__('uikit.title')" :breadcrumbs="[['label' => __('ui.app_name'), 'url' => url('/')], ['label' => __('uikit.title')]]">
    <p class="max-w-3xl text-sm text-stone-600">{{ __('uikit.intro') }}</p>

    <nav aria-labelledby="uikit-contents" class="flex flex-col gap-2">
        <h2 id="uikit-contents" class="text-sm font-semibold text-stone-900">{{ __('uikit.contents') }}</h2>
        <ul class="flex flex-wrap gap-2">
            @foreach ($sections as $section)
                <li>
                    <a href="#{{ str_replace('_', '-', $section) }}" class="inline-flex rounded-full border border-stone-200 bg-white px-3 py-1 text-sm text-stone-700 hover:border-brand-300 hover:text-brand-700">
                        {{ __("uikit.sections.{$section}.title") }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <x-ui.card id="colors" class="scroll-mt-20" :title="__('uikit.sections.colors.title')" :description="__('uikit.sections.colors.description')">
        <ul class="grid grid-cols-3 gap-3 sm:grid-cols-6 lg:grid-cols-11">
            @foreach ($brandSwatches as $shade => $class)
                <li class="flex flex-col gap-1.5">
                    <span class="h-12 rounded-lg ring-1 ring-black/5 ring-inset {{ $class }}"></span>
                    <span class="text-xs text-stone-600" dir="ltr">brand-{{ $shade }}</span>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <x-ui.card id="typography" class="scroll-mt-20" :title="__('uikit.sections.typography.title')" :description="__('uikit.sections.typography.description')">
        <div class="flex flex-col gap-3">
            <p class="text-3xl font-bold text-stone-900">{{ __('uikit.typography.heading') }}</p>
            <p class="text-xl font-semibold text-stone-800">{{ __('uikit.typography.subheading') }}</p>
            <p class="max-w-2xl text-base text-stone-700">{{ __('uikit.typography.body') }}</p>
            <p class="text-sm text-stone-500">{{ __('uikit.typography.small') }}</p>
            <p class="text-base text-stone-700" dir="ltr">Latin · Tawasol 0123456789</p>
        </div>
    </x-ui.card>

    <x-ui.card id="buttons" class="scroll-mt-20" :title="__('uikit.sections.buttons.title')" :description="__('uikit.sections.buttons.description')">
        <div class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center gap-3">
                @foreach (['primary', 'secondary', 'danger', 'ghost'] as $variant)
                    <x-ui.button :variant="$variant">{{ __("uikit.variants.{$variant}") }}</x-ui.button>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @foreach (['primary', 'secondary', 'danger', 'ghost'] as $variant)
                    <x-ui.button :variant="$variant" size="sm">{{ __("uikit.variants.{$variant}") }} · {{ __('uikit.buttons.small') }}</x-ui.button>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button icon="plus">{{ __('uikit.buttons.with_icon') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="url('/')">{{ __('uikit.buttons.link') }}</x-ui.button>
                <x-ui.button disabled>{{ __('uikit.buttons.disabled') }}</x-ui.button>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card id="badges" class="scroll-mt-20" :title="__('uikit.sections.badges.title')" :description="__('uikit.sections.badges.description')">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($badgeColors as $color => $status)
                <x-ui.badge :color="$color">{{ __("uikit.status.{$status}") }}</x-ui.badge>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card id="forms" class="scroll-mt-20" :title="__('uikit.sections.forms.title')" :description="__('uikit.sections.forms.description')">
        <div class="grid gap-5 md:grid-cols-2">
            <x-ui.input name="name" :label="__('validation.attributes.name')" required autocomplete="name" />
            <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" :hint="__('uikit.hints.email')" autocomplete="email" />
            <x-ui.input name="password" type="password" :label="__('validation.attributes.password')" :hint="__('uikit.hints.password')" autocomplete="new-password" />
            <x-ui.input name="phone" type="tel" :label="__('validation.attributes.phone')" value="+20 100 123 4567" autocomplete="tel" />
            <x-ui.select
                name="service"
                :label="__('uikit.fields.service')"
                :placeholder="__('uikit.fields.choose')"
                :options="['consultation' => __('uikit.services.consultation'), 'website' => __('uikit.services.website'), 'accounts' => __('uikit.services.accounts')]"
            />
            <x-ui.input name="contact_email" type="email" :label="__('validation.attributes.email')" value="mona@example" required />
            <div class="md:col-span-2"><x-ui.textarea name="message" :label="__('validation.attributes.message')" /></div>
            <x-ui.input name="disabled_field" :label="__('uikit.buttons.disabled')" value="Tawasol" disabled />
            <x-ui.checkbox name="remember_example" :label="__('auth.login.remember')" :hint="__('uikit.hints.email')" checked />
        </div>
    </x-ui.card>

    <x-ui.card id="locale-fields" class="scroll-mt-20" :title="__('uikit.sections.locale_fields.title')" :description="__('uikit.sections.locale_fields.description')">
        <div class="flex flex-col gap-6">
            <x-form.locale-tabs>
                @foreach (\App\Enums\Locale::cases() as $locale)
                    <x-form.locale-panel :locale="$locale">
                        <x-ui.input :name="'headline['.$locale->value.']'" :label="__('uikit.fields.headline')" required />
                        <x-ui.textarea :name="'bio['.$locale->value.']'" :label="__('uikit.fields.bio')" :hint="__('uikit.hints.bio')" rows="3" />
                    </x-form.locale-panel>
                @endforeach
            </x-form.locale-tabs>

            <div class="flex flex-col gap-3 border-t border-stone-200 pt-5">
                <p class="text-sm font-medium text-stone-700">{{ __('uikit.single_language') }}</p>
                <x-form.locale-tabs :locales="['ar']">
                    <x-form.locale-panel locale="ar">
                        <x-ui.input name="tagline[ar]" :label="__('uikit.fields.headline')" />
                    </x-form.locale-panel>
                </x-form.locale-tabs>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card id="tabs" class="scroll-mt-20" :title="__('uikit.sections.tabs.title')" :description="__('uikit.sections.tabs.description')">
        <x-ui.tabs :tabs="__('uikit.tab_names')" :label="__('uikit.sections.tabs.title')">
            @foreach (__('uikit.tab_panels') as $tab => $text)
                <x-ui.tab-panel :name="$tab">
                    <p class="text-sm text-stone-700">{{ $text }}</p>
                </x-ui.tab-panel>
            @endforeach
        </x-ui.tabs>
    </x-ui.card>

    <div id="cards" class="flex scroll-mt-20 flex-col gap-3">
        <div class="flex flex-col gap-1">
            <h2 class="text-base font-semibold text-stone-900">{{ __('uikit.sections.cards.title') }}</h2>
            <p class="text-sm text-stone-500">{{ __('uikit.sections.cards.description') }}</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.card :title="__('uikit.card.title')" :description="__('uikit.card.description')">
                <x-slot:actions>
                    <x-ui.badge color="green">{{ __('uikit.status.published') }}</x-ui.badge>
                </x-slot:actions>

                <p class="text-sm text-stone-700">{{ __('uikit.card.body') }}</p>

                <x-slot:footer>
                    <x-ui.button variant="secondary" size="sm">{{ __('uikit.card.cancel') }}</x-ui.button>
                    <x-ui.button size="sm">{{ __('uikit.card.save') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>

            <x-ui.card>
                <p class="text-sm text-stone-700">{{ __('uikit.card.body') }}</p>
            </x-ui.card>
        </div>
    </div>

    <div id="table" class="flex scroll-mt-20 flex-col gap-3">
        <div class="flex flex-col gap-1">
            <h2 class="text-base font-semibold text-stone-900">{{ __('uikit.sections.table.title') }}</h2>
            <p class="text-sm text-stone-500">{{ __('uikit.sections.table.description') }}</p>
        </div>

        <x-ui.table :caption="__('uikit.table.caption')">
            <x-slot:head>
                <x-ui.table.th>{{ __('uikit.table.name') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('uikit.table.service') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('uikit.table.status') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('uikit.table.value') }}</x-ui.table.th>
                <x-ui.table.th>{{ __('uikit.table.received') }}</x-ui.table.th>
            </x-slot:head>

            @foreach ($leads as $lead)
                <tr>
                    <x-ui.table.td class="font-medium text-stone-900"><bdi>{{ $lead['name'] }}</bdi></x-ui.table.td>
                    <x-ui.table.td><bdi>{{ $lead['service'] }}</bdi></x-ui.table.td>
                    <x-ui.table.td>
                        <x-ui.badge :color="$statusColors[$lead['status']]">{{ __('uikit.status.'.$lead['status']) }}</x-ui.badge>
                    </x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">{{ $format->money($lead['value'], 'EGP') }}</x-ui.table.td>
                    <x-ui.table.td class="whitespace-nowrap">
                        <time datetime="{{ $lead['received_at']->toIso8601String() }}" title="{{ $format->dateTime($lead['received_at']) }}">{{ $format->relative($lead['received_at']) }}</time>
                    </x-ui.table.td>
                </tr>
            @endforeach
        </x-ui.table>

        {{ $leads->fragment('table')->links() }}
    </div>

    <div id="empty-state" class="flex scroll-mt-20 flex-col gap-3">
        <div class="flex flex-col gap-1">
            <h2 class="text-base font-semibold text-stone-900">{{ __('uikit.sections.empty_state.title') }}</h2>
            <p class="text-sm text-stone-500">{{ __('uikit.sections.empty_state.description') }}</p>
        </div>

        <x-ui.empty-state icon="inbox" :title="__('uikit.empty.title')" :description="__('uikit.empty.description')">
            <x-ui.button icon="globe" variant="secondary">{{ __('uikit.empty.action') }}</x-ui.button>
        </x-ui.empty-state>
    </div>

    <x-ui.card id="modal" class="scroll-mt-20" :title="__('uikit.sections.modal.title')" :description="__('uikit.sections.modal.description')">
        <x-ui.button variant="danger" x-on:click="$dispatch('open-modal', 'uikit-delete')">{{ __('uikit.modal.open') }}</x-ui.button>

        <x-ui.modal name="uikit-delete" :title="__('uikit.modal.title')">
            <p class="text-sm text-stone-600">{{ __('uikit.modal.body') }}</p>

            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'uikit-delete')">{{ __('uikit.modal.cancel') }}</x-ui.button>
                <x-ui.button variant="danger" x-on:click="$dispatch('close-modal', 'uikit-delete')">{{ __('uikit.modal.confirm') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </x-ui.card>

    <x-ui.card id="icons" class="scroll-mt-20" :title="__('uikit.sections.icons.title')" :description="__('uikit.sections.icons.description')">
        <ul class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-7">
            @foreach ($iconNames as $iconName)
                <li class="flex flex-col items-center gap-2 rounded-lg border border-stone-200 p-3 text-stone-700">
                    <x-ui.icon :name="$iconName" class="size-6" />
                    <span class="text-xs text-stone-500" dir="ltr">{{ $iconName }}</span>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <x-ui.card id="formatting" class="scroll-mt-20" :title="__('uikit.sections.formatting.title')" :description="__('uikit.sections.formatting.description')">
        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[max-content_1fr]">
            <dt class="font-medium text-stone-800">{{ __('uikit.formatting.number') }}</dt>
            <dd class="text-stone-700">{{ $format->number(1234567.891) }}</dd>
            <dt class="font-medium text-stone-800">{{ __('uikit.formatting.money') }}</dt>
            <dd class="text-stone-700">{{ $format->money(150050, 'EGP') }} · {{ $format->money(4999, 'USD') }}</dd>
            <dt class="font-medium text-stone-800">{{ __('uikit.formatting.date') }}</dt>
            <dd class="text-stone-700">{{ $format->date($now) }}</dd>
            <dt class="font-medium text-stone-800">{{ __('uikit.formatting.date_time') }}</dt>
            <dd class="text-stone-700">{{ $format->dateTime($now) }}</dd>
            <dt class="font-medium text-stone-800">{{ __('uikit.formatting.relative') }}</dt>
            <dd class="text-stone-700">{{ $format->relative($now->subMinutes(5)) }}</dd>
        </dl>
    </x-ui.card>
</x-layouts::app>
