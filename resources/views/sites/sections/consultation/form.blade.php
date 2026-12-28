{{--
    Shared · Consultation, form (P1-42): the title and introduction on the start side and the
    form in a card beside them. Styled with the theme tokens only. $form (FormSchema) comes
    from SectionRenderer.
--}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
    <div class="@container mx-auto max-w-6xl">
        <div class="grid items-start gap-10 @3xl:grid-cols-[2fr_3fr] @3xl:gap-14">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />
            <div class="rounded-site border border-line bg-surface p-6 sm:p-8">
                <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" />
            </div>
        </div>
    </div>
</x-sites.section>
