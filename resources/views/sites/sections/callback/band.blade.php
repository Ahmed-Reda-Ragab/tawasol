{{--
    Shared · Call-back, band (P1-40): a full-width strip in the primary colour with the title on
    the start side and a short form beside it, its inputs in one row where there is room.
    Styled with the theme tokens only. $form (FormSchema) comes from SectionRenderer.
--}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="bg-primary px-6 py-14 text-on-primary sm:py-16">
    <div class="@container mx-auto max-w-6xl">
        <div class="grid items-center gap-8 @4xl:grid-cols-[2fr_3fr] @4xl:gap-12">
            <div class="flex flex-col gap-3">
                @if (filled($content['title'] ?? null))
                    <h2 class="font-heading text-3xl font-bold text-balance sm:text-4xl" dir="auto">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['intro'] ?? null))
                    <p class="text-lg leading-relaxed whitespace-pre-line text-on-primary" dir="auto">{{ $content['intro'] }}</p>
                @endif
            </div>

            <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" layout="inline" :styles="[
                'label' => 'text-sm font-medium text-on-primary',
                'field' => 'block w-full rounded-site border border-transparent bg-page px-4 py-3 text-ink outline-none transition focus:border-on-primary focus:ring-4 focus:ring-on-primary/25',
                'button' => 'site-button-on-primary rounded-site bg-on-primary px-7 py-3 text-sm font-semibold text-primary shadow-sm',
                'secondary' => 'rounded-site border border-on-primary px-6 py-3 text-sm font-semibold text-on-primary',
                'note' => 'text-sm text-on-primary',
                'choice' => 'flex cursor-pointer items-center gap-2 rounded-site border border-on-primary/40 px-3 py-2 text-sm text-on-primary has-checked:border-on-primary has-checked:bg-on-primary/10',
            ]" />
        </div>
    </div>
</x-sites.section>
