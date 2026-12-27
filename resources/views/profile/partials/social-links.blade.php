{{--
    Social links editor: rows of platform + https link, added and removed with Alpine.
    Rows post as social_links[i][platform] and social_links[i][url]; after a failed
    submit the old rows come back in the same order, so errors line up by index.
--}}
@php
    $savedLinks = old('social_links', $profile->social_links ?? []);
    $rows = array_values(array_map(
        static fn (array $link, int $index): array => ['uid' => $index, 'platform' => (string) ($link['platform'] ?? ''), 'url' => (string) ($link['url'] ?? '')],
        is_array($savedLinks) ? array_values($savedLinks) : [],
        array_keys(is_array($savedLinks) ? array_values($savedLinks) : []),
    ));
    $linkErrors = collect(($errors ?? new \Illuminate\Support\ViewErrorBag)->getMessages())
        ->filter(static fn (array $messages, string $key): bool => str_starts_with($key, 'social_links'))
        ->map(static fn (array $messages): string => $messages[0])
        ->all();
    $fieldClasses = 'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-stone-900 shadow-xs placeholder:text-stone-400 focus:outline-2';
@endphp

<div
    x-data="{
        rows: @js($rows),
        errors: @js($linkErrors),
        max: {{ \App\Modules\Profile\Http\Requests\UpdateProfileRequest::MAX_SOCIAL_LINKS }},
        nextUid: {{ count($rows) }},
        add() {
            if (this.rows.length >= this.max) return;
            this.rows.push({ uid: this.nextUid++, platform: '', url: '' });
            this.$nextTick(() => this.$refs.list.querySelector('li:last-child select')?.focus());
        },
        remove(index) {
            this.rows.splice(index, 1);
            this.errors = {};
        },
        errorFor(index, field) {
            return this.errors[`social_links.${index}.${field}`] ?? null;
        },
    }"
    class="flex flex-col gap-4"
>
    @if ($message = ($errors ?? new \Illuminate\Support\ViewErrorBag)->first('social_links'))
        <p class="text-sm text-red-600">{{ $message }}</p>
    @endif

    <ul x-ref="list" class="flex flex-col gap-3">
        <template x-for="(row, index) in rows" :key="row.uid">
            <li class="grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-start">
                <div class="flex flex-col gap-1.5">
                    <label class="sr-only" :for="`social-platform-${row.uid}`">{{ __('profile.social.platform') }}</label>
                    <select
                        :id="`social-platform-${row.uid}`"
                        :name="`social_links[${index}][platform]`"
                        x-model="row.platform"
                        :aria-invalid="errorFor(index, 'platform') ? 'true' : null"
                        class="{{ $fieldClasses }}"
                        :class="errorFor(index, 'platform') ? 'border-red-400 focus:border-red-500 focus:outline-red-500/25' : 'border-stone-300 focus:border-brand-500 focus:outline-brand-500/25'"
                    >
                        <option value="">{{ __('profile.social.choose') }}</option>
                        @foreach (\App\Modules\Profile\Enums\SocialPlatform::cases() as $platform)
                            <option value="{{ $platform->value }}">{{ $platform->label() }}</option>
                        @endforeach
                    </select>
                    <p x-show="errorFor(index, 'platform')" x-text="errorFor(index, 'platform')" class="text-sm text-red-600"></p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="sr-only" :for="`social-url-${row.uid}`">{{ __('profile.social.url') }}</label>
                    <input
                        type="url"
                        dir="ltr"
                        placeholder="https://"
                        maxlength="255"
                        :id="`social-url-${row.uid}`"
                        :name="`social_links[${index}][url]`"
                        x-model="row.url"
                        :aria-invalid="errorFor(index, 'url') ? 'true' : null"
                        class="{{ $fieldClasses }}"
                        :class="errorFor(index, 'url') ? 'border-red-400 focus:border-red-500 focus:outline-red-500/25' : 'border-stone-300 focus:border-brand-500 focus:outline-brand-500/25'"
                    >
                    <p x-show="errorFor(index, 'url')" x-text="errorFor(index, 'url')" class="text-sm text-red-600"></p>
                </div>

                <x-ui.button type="button" variant="ghost" size="sm" x-on:click="remove(index)">
                    <x-ui.icon name="x" class="size-4" />
                    <span>{{ __('profile.social.remove') }}</span>
                </x-ui.button>
            </li>
        </template>
    </ul>

    <p x-show="rows.length === 0" class="text-sm text-stone-500">{{ __('profile.social.empty') }}</p>

    <div>
        <x-ui.button type="button" variant="secondary" size="sm" x-on:click="add()" x-bind:disabled="rows.length >= max">
            <x-ui.icon name="plus" class="size-4" />
            <span>{{ __('profile.social.add') }}</span>
        </x-ui.button>
    </div>
</div>
