{{-- Modern · Contact. A gradient-edged panel with the form on dark glass. --}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="scroll-mt-24 px-6 py-16 sm:py-24">
    <div class="mx-auto max-w-6xl rounded-[2rem] bg-linear-to-br from-primary/60 via-line to-accent/60 p-px">
        <div class="grid gap-12 rounded-[calc(2rem-1px)] bg-surface p-8 sm:p-14 lg:grid-cols-2">
            <div class="flex flex-col gap-6">
                @if (filled($content['title'] ?? null))
                    <h2 class="font-heading text-4xl font-bold text-balance sm:text-5xl">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="text-lg leading-relaxed text-muted">{{ $content['intro'] }}</p>
                @endif
                @include('sites.partials.direct-contacts', ['linkClass' => 'text-lg font-semibold text-accent-ink hover:underline'])
            </div>

            <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" :styles="[
                'label' => 'text-sm font-medium text-muted',
                'field' => 'block w-full rounded-2xl border border-line bg-page px-4 py-3.5 text-ink outline-none transition placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/20',
                'button' => 'site-button rounded-full bg-linear-to-r rtl:bg-linear-to-l from-primary to-accent px-8 py-3.5 font-semibold text-on-primary',
                'note' => 'text-sm text-muted',
            ]" />
        </div>
    </div>
</x-sites.section>
