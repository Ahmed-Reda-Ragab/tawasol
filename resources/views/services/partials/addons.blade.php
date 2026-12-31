{{--
    A service's add-ons (S25): rows of a name per language and a price, added and removed with
    Alpine. Rows post as addons[i][id], addons[i][name][ar] and addons[i][price]; after a
    failed submit the old rows come back in the same order, so errors line up by index.
    $service, $locales (the main language first).
--}}
@php
    $saved = $service->exists ? $service->addons->map(static fn ($addon): array => [
        'id' => $addon->id,
        'name' => $addon->getTranslations('name'),
        'price' => rtrim(rtrim(number_format($addon->price_amount / 100, 2, '.', ''), '0'), '.'),
    ])->all() : [];
    $rows = [];

    foreach (array_values((array) old('addons', $saved)) as $index => $row) {
        $rows[] = [
            'uid' => $index,
            'id' => (string) ($row['id'] ?? ''),
            'name' => collect($locales)->mapWithKeys(static fn ($locale): array => [$locale->value => (string) ($row['name'][$locale->value] ?? '')])->all(),
            'price' => (string) ($row['price'] ?? ''),
        ];
    }

    $blank = collect($locales)->mapWithKeys(static fn ($locale): array => [$locale->value => ''])->all();
    $rowErrors = collect($errors->getMessages())
        ->filter(static fn (array $messages, string $key): bool => str_starts_with($key, 'addons.'))
        ->map(static fn (array $messages): string => $messages[0])
        ->all();
    $fieldClasses = 'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-stone-900 shadow-xs focus:outline-2';
    $borders = "'border-red-400 focus:border-red-500 focus:outline-red-500/25' : 'border-stone-300 focus:border-brand-500 focus:outline-brand-500/25'";
@endphp

<div
    x-data="{
        rows: @js($rows),
        errors: @js((object) $rowErrors),
        max: {{ \App\Modules\Catalog\Models\Service::MAX_ADDONS }},
        nextUid: {{ count($rows) }},
        add() {
            if (this.rows.length >= this.max) return;
            this.rows.push({ uid: this.nextUid++, id: '', name: @js($blank), price: '' });
            this.$nextTick(() => this.$refs.list.querySelector('li:last-child input:not([type=hidden])')?.focus());
        },
        remove(index) {
            this.rows.splice(index, 1);
            this.errors = {};
            this.$nextTick(() => this.$refs.add.focus());
        },
        errorFor(index, field) {
            return this.errors[`addons.${index}.${field}`] ?? null;
        },
    }"
    class="flex flex-col gap-4"
    data-service="addons"
>
    <x-ui.error for="addons" />

    <ul x-ref="list" class="flex flex-col gap-4" x-show="rows.length > 0">
        <template x-for="(row, index) in rows" :key="row.uid">
            <li class="grid gap-3 rounded-lg border border-stone-200 p-3 sm:grid-cols-[1fr_1fr_9rem_auto] sm:items-start">
                <input type="hidden" :name="`addons[${index}][id]`" :value="row.id">
                @foreach ($locales as $locale)
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-stone-800" :for="`addon-{{ $locale->value }}-${row.uid}`">{{ __('services.addons.name', ['language' => $locale->nativeName()]) }}</label>
                        <input
                            type="text"
                            lang="{{ $locale->value }}"
                            dir="{{ $locale->direction() }}"
                            maxlength="120"
                            :id="`addon-{{ $locale->value }}-${row.uid}`"
                            :name="`addons[${index}][name][{{ $locale->value }}]`"
                            x-model="row.name.{{ $locale->value }}"
                            :aria-invalid="errorFor(index, 'name.{{ $locale->value }}') ? 'true' : null"
                            class="{{ $fieldClasses }}"
                            :class="errorFor(index, 'name.{{ $locale->value }}') ? {{ $borders }}"
                        >
                        <p x-show="errorFor(index, 'name.{{ $locale->value }}')" x-text="errorFor(index, 'name.{{ $locale->value }}')" class="text-sm text-red-600"></p>
                    </div>
                @endforeach

                <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-stone-800" :for="`addon-price-${row.uid}`">{{ __('services.addons.price') }}</label>
                    <input
                        type="text"
                        inputmode="decimal"
                        dir="ltr"
                        :id="`addon-price-${row.uid}`"
                        :name="`addons[${index}][price]`"
                        x-model="row.price"
                        :aria-invalid="errorFor(index, 'price') ? 'true' : null"
                        class="{{ $fieldClasses }}"
                        :class="errorFor(index, 'price') ? {{ $borders }}"
                    >
                    <p x-show="errorFor(index, 'price')" x-text="errorFor(index, 'price')" class="text-sm text-red-600"></p>
                </div>

                <x-ui.button type="button" variant="ghost" size="sm" class="sm:mt-7" x-on:click="remove(index)">
                    <x-ui.icon name="x" class="size-4" />
                    <span>{{ __('services.addons.remove') }}</span>
                </x-ui.button>
            </li>
        </template>
    </ul>

    <div>
        <x-ui.button type="button" variant="secondary" size="sm" x-ref="add" x-on:click="add()" x-bind:disabled="rows.length >= max">
            <x-ui.icon name="plus" class="size-4" />
            <span>{{ __('services.addons.add') }}</span>
        </x-ui.button>
    </div>
</div>
