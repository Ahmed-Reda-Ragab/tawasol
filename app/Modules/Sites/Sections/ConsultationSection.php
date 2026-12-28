<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Modules\Sites\DTOs\Forms\VisitorField;

/**
 * «اطلب استشارة»: a consultation request (form_type consultation). The visitor picks the
 * topic among the owner's services, how and when they would like to talk, describes what
 * they need in a few words, and leaves a name and a phone number.
 */
final class ConsultationSection extends FormSectionType
{
    public function key(): string
    {
        return 'consultation';
    }

    public function formType(): string
    {
        return 'consultation';
    }

    public function standardFields(): array
    {
        return [
            VisitorField::service()->labelled('forms.fields.topic')->withDefaults(true, false),
            VisitorField::preferredContact()->withDefaults(true, false),
            VisitorField::preferredDay()->withDefaults(true, false),
            VisitorField::timeWindow()->withDefaults(true, false),
            VisitorField::message()->labelled('forms.fields.description')->withDefaults(true, false),
            VisitorField::name(),
            VisitorField::phone()->withDefaults(true, true),
            VisitorField::email()->withDefaults(false, false),
            VisitorField::company()->withDefaults(false, false),
            VisitorField::consent()->withDefaults(false, false),
        ];
    }

    public function variants(): array
    {
        return ['form', 'card'];
    }
}
