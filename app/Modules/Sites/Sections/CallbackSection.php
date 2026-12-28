<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Modules\Sites\DTOs\Forms\VisitorField;

/**
 * «اطلب مكالمة»: a quick call-back request (form_type callback). The visitor leaves a name,
 * a phone number and, if they like, the best time to call. The phone is locked on: a
 * call-back without a number cannot be answered.
 */
final class CallbackSection extends FormSectionType
{
    public function key(): string
    {
        return 'callback';
    }

    public function formType(): string
    {
        return 'callback';
    }

    public function standardFields(): array
    {
        return [
            VisitorField::name(),
            VisitorField::phone()->locked(),
            VisitorField::timeWindow()->withDefaults(true, false),
            VisitorField::preferredDay()->withDefaults(false, false),
            VisitorField::email()->withDefaults(false, false),
            VisitorField::message()->labelled('forms.fields.note')->withDefaults(false, false),
            VisitorField::consent()->withDefaults(false, false),
        ];
    }

    public function variants(): array
    {
        return ['band', 'card'];
    }
}
