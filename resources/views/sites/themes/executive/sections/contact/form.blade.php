{{-- Executive · Contact. Navy band with the form on a white card. --}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="bg-primary px-6 py-20 text-on-primary sm:py-24">
    <div class="mx-auto grid max-w-6xl items-start gap-12 lg:grid-cols-12">
        <div class="flex flex-col gap-6 lg:col-span-5">
            <span aria-hidden="true" class="h-px w-16 bg-accent"></span>
            @if (filled($content['title'] ?? null))
                <h2 class="font-heading text-4xl font-bold text-balance sm:text-5xl">{{ $content['title'] }}</h2>
            @endif
            @if (filled($content['intro'] ?? null))
                <p class="text-lg leading-relaxed">{{ $content['intro'] }}</p>
            @endif
            @include('sites.partials.direct-contacts', ['linkClass' => 'text-lg font-semibold text-on-primary underline decoration-accent decoration-2 underline-offset-8 transition hover:decoration-on-primary'])
        </div>

        <div class="rounded-site bg-surface p-6 text-ink shadow-2xl sm:p-10 lg:col-span-7">
            <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" :styles="[
                'label' => 'text-sm font-semibold text-primary-ink',
                'field' => 'block w-full rounded-site border border-line bg-page px-4 py-3 text-ink outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20',
                'button' => 'site-button rounded-site bg-primary px-8 py-3.5 text-sm font-semibold text-on-primary',
                'note' => 'text-sm text-muted',
            ]" />
        </div>
    </div>
</x-sites.section>
