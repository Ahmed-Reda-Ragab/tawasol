{{-- vCard · Contact tab. --}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="flex flex-col gap-6">
    <div class="flex flex-col gap-3">
        @if (filled($content['title'] ?? null))
            <h2 class="flex flex-col gap-3 font-heading text-3xl font-extrabold">
                {{ $content['title'] }}
                <span aria-hidden="true" class="h-1 w-12 rounded-full bg-accent"></span>
            </h2>
        @endif
        @if (filled($content['intro'] ?? null))
            <p class="leading-relaxed text-muted">{{ $content['intro'] }}</p>
        @endif
    </div>

    @include('sites.partials.direct-contacts', ['linkClass' => 'font-bold text-primary-ink hover:underline'])

    <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" :styles="[
        'label' => 'text-sm font-bold',
        'field' => 'block w-full rounded-xl border border-line bg-page px-4 py-3 text-ink outline-none transition focus:border-primary focus:bg-surface focus:ring-4 focus:ring-primary/10',
        'button' => 'site-button rounded-full bg-primary px-8 py-3 text-sm font-bold text-on-primary shadow-md shadow-primary/30',
        'note' => 'text-sm text-muted',
    ]" />
</x-sites.section>
