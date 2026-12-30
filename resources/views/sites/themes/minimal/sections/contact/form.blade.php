{{-- Minimal · Contact. Copy and direct contacts beside the form. --}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-16 px-6 py-16 sm:py-24">
    <div class="mx-auto grid max-w-5xl gap-10 rounded-site bg-surface p-6 sm:p-10 md:grid-cols-12 md:gap-12">
        <div class="flex flex-col gap-6 md:col-span-5">
            @if (filled($content['title'] ?? null))
                <h2 class="font-heading text-3xl font-semibold text-balance sm:text-4xl">{{ $content['title'] }}</h2>
            @endif
            @if (filled($content['intro'] ?? null))
                <p class="text-lg leading-relaxed text-muted">{{ $content['intro'] }}</p>
            @endif
            @include('sites.partials.direct-contacts', ['linkClass' => 'font-medium text-primary-ink hover:underline'])
        </div>

        <div class="md:col-span-7">
            <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" :styles="[
                'label' => 'text-sm font-medium',
                'field' => 'block w-full rounded-site border border-line bg-page px-4 py-3 text-ink outline-none transition focus:border-primary focus:ring-4 focus:ring-primary/10',
                'button' => 'site-button rounded-full bg-primary px-7 py-3 text-sm font-semibold text-on-primary',
                'note' => 'text-sm text-muted',
            ]" />
        </div>
    </div>
</x-sites.section>
