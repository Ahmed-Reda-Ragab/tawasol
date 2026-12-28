{{--
    The contact form, kept for theme views written before the form framework (P1-39): it draws
    the section's form with <x-sites.form> in the theme's own styles. New views use the component.

    @include('sites.partials.contact-form', ['styles' => ['label' => '…', 'field' => '…', 'button' => '…', 'note' => '…']])

    Reads $form, $site and $sectionId from the section view that includes it.
--}}
<x-sites.form :schema="$form" :site="$site" :section-id="$sectionId ?? null" :styles="$styles ?? []" />
