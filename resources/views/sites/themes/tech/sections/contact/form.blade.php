{{--
    Tech · Contact: one raised card in two parts. The start part is the theme's navy (tech-night, in
    every tone, since it sits on the card): the title, introduction and the owner's direct contacts over
    a dot grid. The end part holds the form, styled by the section's tone.
--}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
    <div class="mx-auto grid max-w-6xl overflow-hidden rounded-site border border-line bg-surface shadow-xl shadow-ink/5 lg:grid-cols-12">
        <div class="tech-night relative isolate flex flex-col gap-6 overflow-hidden p-8 sm:p-10 lg:col-span-5">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="tech-dots absolute -end-6 -bottom-6 h-24 w-32 opacity-40 lg:h-40 lg:w-48 lg:opacity-60"></div>
                <div class="absolute -top-24 -start-24 size-72 rounded-full bg-primary/35 blur-3xl"></div>
            </div>

            @if (filled($content['title'] ?? null))
                <h2 class="flex flex-col gap-3 font-heading text-3xl font-bold text-balance sm:text-4xl" dir="auto">
                    {{ $content['title'] }}
                    <span aria-hidden="true" class="h-1 w-12 rounded-site bg-accent"></span>
                </h2>
            @endif
            @if (filled($content['intro'] ?? null))
                <p class="text-lg leading-relaxed text-muted" dir="auto">{{ $content['intro'] }}</p>
            @endif
            @include('sites.partials.direct-contacts', ['linkClass' => 'w-fit font-semibold text-accent hover:underline'])
        </div>

        <div class="p-8 sm:p-10 lg:col-span-7">
            @include('sites.partials.contact-form', ['styles' => [
                'label' => 'text-sm font-medium',
                'field' => 'block w-full rounded-site border border-line bg-page px-4 py-3 text-ink outline-none transition focus:border-primary focus:ring-4 focus:ring-primary/15',
                'button' => 'site-button inline-flex items-center gap-2 rounded-site bg-primary px-7 py-3.5 text-sm font-semibold text-on-primary shadow-lg shadow-primary/20',
                'note' => 'text-sm text-muted',
            ]])
        </div>
    </div>
</x-sites.section>
