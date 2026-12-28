{{--
    Shared · Consultation, card (P1-42): a compact centred card with the title, the introduction
    and the form. Styled with the theme tokens only. $form (FormSchema) comes from SectionRenderer.
--}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
    <div class="mx-auto flex max-w-2xl flex-col gap-8 rounded-site border border-line bg-surface p-6 shadow-sm sm:p-10">
        <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" align="center" />
        <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" />
    </div>
</x-sites.section>
