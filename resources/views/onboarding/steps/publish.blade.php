{{--
    Step 6: the website address, then the pre-publish checks (P1-09). A blocking problem,
    such as an email address not confirmed yet, keeps the publish button disabled.
    $website, $publication (PublicationState with its checks), $slug (the suggested address).
--}}
@if ($website !== null && $publication !== null)
    <div class="flex flex-col gap-6" x-data="{ slug: {{ \Illuminate\Support\Js::from(old('slug', $slug)) }} }">
        @if ($publication->isLive)
            <p class="flex items-center gap-2 text-sm text-emerald-700"><x-ui.icon name="check-circle" class="size-5 shrink-0" />{{ __('onboarding.steps.publish.live') }}</p>
        @endif

        <div class="flex flex-col gap-1.5">
            <x-ui.input
                name="slug"
                :label="__('publishing.fields.slug')"
                :value="$slug"
                :hint="__('publishing.hints.slug')"
                required
                minlength="3"
                maxlength="40"
                dir="ltr"
                autocomplete="off"
                autocapitalize="none"
                spellcheck="false"
                x-model="slug"
            />
            <p class="text-sm text-stone-500" dir="ltr">{{ $address['before'] }}<span x-text="slug">{{ old('slug', $slug) }}</span>{{ $address['after'] }}</p>
        </div>

        @if ($publication->report !== null)
            @include('websites.partials.publish-checks', ['report' => $publication->report])
        @endif
    </div>
@endif
