<x-layouts::app help="profile" :title="__('profile.title')" :breadcrumbs="[['label' => __('profile.title')]]">
    @include('partials.profile-nav')

    <p class="max-w-2xl text-sm text-stone-600">{{ __('profile.intro') }}</p>

    <form id="profile-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-ui.card :title="__('profile.basics')" :description="__('profile.basics_intro', ['language' => $locales[0]->nativeName()])">
            <x-form.locale-tabs :locales="$locales">
                @foreach ($locales as $locale)
                    <x-form.locale-panel :locale="$locale">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.input
                                name="name[{{ $locale->value }}]"
                                :label="__('profile.fields.name')"
                                :value="$profile->getTranslationWithoutFallback('name', $locale->value)"
                                :required="$loop->first"
                                maxlength="120"
                            />
                            <x-ui.input
                                name="headline[{{ $locale->value }}]"
                                :label="__('profile.fields.headline')"
                                :value="$profile->getTranslationWithoutFallback('headline', $locale->value)"
                                :hint="__('profile.hints.headline')"
                                maxlength="160"
                            />
                            <x-ui.input
                                name="location[{{ $locale->value }}]"
                                :label="__('profile.fields.location')"
                                :value="$profile->getTranslationWithoutFallback('location', $locale->value)"
                                :hint="__('profile.hints.location')"
                                maxlength="120"
                            />
                        </div>
                        <x-ui.textarea
                            name="bio[{{ $locale->value }}]"
                            :label="__('profile.fields.bio')"
                            :value="$profile->getTranslationWithoutFallback('bio', $locale->value)"
                            :hint="__('profile.hints.bio')"
                            rows="6"
                            maxlength="2000"
                        />
                    </x-form.locale-panel>
                @endforeach
            </x-form.locale-tabs>
        </x-ui.card>

        <x-ui.card :title="__('profile.photo')" :description="__('profile.photo_intro')">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                @if ($avatar = $profile->avatarUrl('thumb'))
                    <img src="{{ $avatar }}" alt="{{ __('profile.photo_alt', ['name' => $profile->name]) }}" class="size-24 shrink-0 rounded-full object-cover ring-1 ring-stone-200">
                @else
                    <div class="flex size-24 shrink-0 items-center justify-center rounded-full bg-brand-50 text-2xl font-semibold text-brand-700 ring-1 ring-brand-100" aria-hidden="true">
                        {{ mb_substr($profile->name, 0, 1) }}
                    </div>
                @endif

                <div class="flex flex-1 flex-col gap-3">
                    <x-ui.file name="photo" :label="__('profile.photo_upload')" accept="image/jpeg,image/png,image/webp" />

                    @if ($avatar)
                        <div>
                            <x-ui.button type="submit" form="remove-photo-form" variant="secondary" size="sm">{{ __('profile.photo_remove') }}</x-ui.button>
                        </div>
                    @endif
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('profile.contact')" :description="__('profile.contact_intro')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="public_email" type="email" :label="__('profile.fields.public_email')" :value="$profile->public_email" autocomplete="email" />
                <x-ui.input name="public_phone" type="tel" :label="__('profile.fields.public_phone')" :value="$profile->public_phone" :hint="__('profile.hints.public_phone')" autocomplete="tel" />
            </div>
        </x-ui.card>

        <x-ui.card :title="__('profile.social.title')" :description="__('profile.social.intro')">
            @include('profile.partials.social-links')

            <x-slot:footer>
                <x-ui.button type="submit">{{ __('profile.save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>

    @include('profile.partials.cv')

    <form id="remove-photo-form" method="POST" action="{{ route('profile.photo.destroy') }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</x-layouts::app>
