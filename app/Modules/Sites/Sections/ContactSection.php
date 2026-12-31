<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Services\WhatsAppSummary;

/**
 * The contact form (form_type contact), plus the public email and phone from the profile
 * when the owner shows them. "split" puts the form beside the details: the email, the
 * phone, the location and a WhatsApp link to the phone.
 *
 * Content saved before the form framework (title, intro, button_label, success_message,
 * show_email, show_phone) keeps working: every new key falls back to its default.
 */
final class ContactSection extends FormSectionType
{
    public function key(): string
    {
        return 'contact';
    }

    public function formType(): string
    {
        return 'contact';
    }

    public function standardFields(): array
    {
        return [
            VisitorField::name(),
            VisitorField::email()->withDefaults(true, true),
            VisitorField::phone()->withDefaults(true, false),
            VisitorField::company()->withDefaults(false, false),
            VisitorField::service()->withDefaults(false, false),
            VisitorField::preferredContact()->withDefaults(false, false),
            VisitorField::message()->withDefaults(true, true),
            VisitorField::consent()->withDefaults(false, false),
        ];
    }

    protected function ownFields(): array
    {
        return [
            new ToggleField('show_email', 'sections.fields.show_email'),
            new ToggleField('show_phone', 'sections.fields.show_phone'),
        ];
    }

    protected function offersReadyForms(): bool
    {
        return true;
    }

    public function variants(): array
    {
        return ['form', 'split'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            ...parent::defaults($locale, $presetKey),
            'show_email' => true,
            'show_phone' => false,
        ];
    }

    /**
     * The owner's details for the split layout: the email and phone the owner shows, the
     * location from the profile, and a WhatsApp link when the phone is shown.
     *
     * @return array{details: array{email: string|null, phone: string|null, location: string|null, whatsapp: string|null}}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $profile = $site->profile;
        $email = ($content['show_email'] ?? false) ? $profile?->publicEmail : null;
        $phone = ($content['show_phone'] ?? false) ? $profile?->publicPhone : null;

        return ['details' => [
            'email' => filled($email) ? $email : null,
            'phone' => filled($phone) ? $phone : null,
            'location' => filled($profile?->location) ? $profile->location : null,
            'whatsapp' => filled($phone) ? WhatsAppSummary::link($phone) : null,
        ]];
    }
}
