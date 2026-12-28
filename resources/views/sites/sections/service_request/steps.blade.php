{{--
    Shared · Service request, steps (P1-41): the same card as "form", asked in steps with Alpine:
    the request, then the contact details, then the custom questions when there are any. Next
    checks the step's required inputs, Back returns, and each step is announced. Without
    JavaScript every step shows at once, as one long form. Styled with the theme tokens only.

    $form (FormSchema) comes from SectionRenderer; $steps from ServiceRequestSection::viewData().
--}}
<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
    <div class="mx-auto flex max-w-3xl flex-col gap-10">
        <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" align="center" />
        <div class="rounded-site border border-line bg-surface p-6 sm:p-10">
            <x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" :steps="$steps" />
        </div>
    </div>
</x-sites.section>
