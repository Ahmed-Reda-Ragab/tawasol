<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * The contact form, plus the public email and phone from the profile when the
 * owner shows them. Submissions become leads once the form is wired in P1-10.
 */
final class ContactSection extends AbstractSectionType
{
    public function key(): string
    {
        return 'contact';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Form;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
            new TextField('success_message', 'sections.fields.success_message', maxLength: 200),
            new ToggleField('show_email', 'sections.fields.show_email'),
            new ToggleField('show_phone', 'sections.fields.show_phone'),
        ];
    }

    public function variants(): array
    {
        return ['form'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.contact.title', [], $locale->value),
            'intro' => __('sections.defaults.contact.intro', [], $locale->value),
            'button_label' => __('sections.defaults.contact.button_label', [], $locale->value),
            'success_message' => __('sections.defaults.contact.success_message', [], $locale->value),
            'show_email' => true,
            'show_phone' => false,
        ];
    }
}
