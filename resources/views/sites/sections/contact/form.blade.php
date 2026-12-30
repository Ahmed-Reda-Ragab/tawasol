{{--
    Shared · Contact, for every theme without its own (plan §5.6). Styled with the theme tokens only.
    Copy and the owner's direct contacts beside the form.
--}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
    <div class="mx-auto grid max-w-6xl gap-10 rounded-site border border-line bg-surface p-6 sm:p-10 lg:grid-cols-12 lg:gap-12">
        <div class="flex flex-col gap-6 lg:col-span-5">
            @if (filled($content['title'] ?? null))
                <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl">
                    {{ $content['title'] }}
                    <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                </h2>
            @endif
            @if (filled($content['intro'] ?? null))
                <p class="text-lg leading-relaxed text-muted">{{ $content['intro'] }}</p>
            @endif
            @include('sites.partials.direct-contacts', ['linkClass' => 'font-semibold text-primary-ink hover:underline'])
        </div>

        <div class="lg:col-span-7">
            <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" :styles="[
                'label' => 'text-sm font-medium',
                'field' => 'block w-full rounded-site border border-line bg-page px-4 py-3 text-ink outline-none transition focus:border-primary focus:ring-4 focus:ring-primary/15',
                'button' => 'site-button rounded-site bg-primary px-7 py-3 text-sm font-semibold text-on-primary',
                'note' => 'text-sm text-muted',
            ]" />
        </div>
    </div>
</x-sites.section>
