{{--
    The profile's CVs (P2-18): one PDF per language, each with its own upload form (errors in
    the language's bag, UploadProfileCvRequest::errorBagFor), and a download link and a remove
    button once uploaded. Websites offer the CV through the hero and about sections' toggle.
--}}
@php
    $format = \App\Support\Localization\LocalizedFormatter::current();
    $maxMegabytes = (int) round(\App\Modules\Profile\Http\Requests\UploadProfileCvRequest::maxKilobytes() / 1024);
@endphp

<x-ui.card id="cv" class="scroll-mt-24" :title="__('profile.cv.title')" :description="__('profile.cv.intro', ['max' => $maxMegabytes])">
    <ul class="-my-4 divide-y divide-stone-100">
        @foreach ($locales as $locale)
            @php
                $cv = $profile->cv($locale);
                $bag = \App\Modules\Profile\Http\Requests\UploadProfileCvRequest::errorBagFor($locale->value);
            @endphp
            <li class="flex flex-col gap-3 py-4" data-cv="{{ $locale->value }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <x-ui.icon name="document-text" @class(['size-7', 'text-brand-600' => $cv, 'text-stone-300' => ! $cv]) />
                        <div class="flex flex-col">
                            <span class="text-sm font-medium text-stone-900">{{ $locale->nativeName() }}</span>
                            <span class="text-xs text-stone-500">
                                @if ($cv)
                                    {{ __('profile.cv.uploaded', [
                                        'size' => __('profile.cv.size', ['size' => $format->number(max(0.1, $cv->size / 1048576), 1)]),
                                        'date' => $format->date($cv->created_at ?? now()),
                                    ]) }}
                                @else
                                    {{ __('profile.cv.none') }}
                                @endif
                            </span>
                        </div>
                    </div>

                    @if ($cv)
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button :href="route('profile.cv.show', $locale->value)" variant="secondary" size="sm" icon="arrow-down-tray">
                                {{ __('profile.cv.download') }}<span class="sr-only"> ({{ $locale->nativeName() }})</span>
                            </x-ui.button>
                            <x-ui.button type="submit" :form="'remove-cv-'.$locale->value" variant="ghost" size="sm" icon="trash">
                                {{ __('profile.cv.remove') }}<span class="sr-only"> ({{ $locale->nativeName() }})</span>
                            </x-ui.button>
                        </div>
                    @endif
                </div>

                <form method="POST" action="{{ route('profile.cv.update', $locale->value) }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    @csrf
                    @method('PUT')
                    <div class="flex-1">
                        <x-ui.file
                            :name="\App\Modules\Profile\Http\Requests\UploadProfileCvRequest::FIELD"
                            :id="'cv-'.$locale->value"
                            :label="($cv ? __('profile.cv.replace') : __('profile.cv.upload')).' ('.$locale->nativeName().')'"
                            :bag="$bag"
                            accept="application/pdf,.pdf"
                            required
                        />
                    </div>
                    <x-ui.button type="submit" variant="secondary" icon="arrow-up-tray">{{ __('profile.cv.save') }}</x-ui.button>
                </form>

                @if ($cv)
                    <form id="remove-cv-{{ $locale->value }}" method="POST" action="{{ route('profile.cv.destroy', $locale->value) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
</x-ui.card>
