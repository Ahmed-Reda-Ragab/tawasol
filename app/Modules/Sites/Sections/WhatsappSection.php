<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\PhoneField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Services\WhatsAppSummary;

/**
 * "Chat on WhatsApp" (P1-44, was P2-14): a wa.me link to the owner with a message the visitor
 * can send at once, in the page language. No form and no lead: each click is counted as a
 * contact intent (POST /clicks, PublicSiteClickController).
 *
 * The number is entered once for every language, in E.164. Without one the profile's public
 * phone is used; with neither, the section shows nothing to
 * visitors and a note in the preview.
 *
 * Variants: band (a band with a title, a line and the button) and floating (a round button
 * fixed at the bottom on the inline end, which RTL puts on the left).
 */
final class WhatsappSection extends AbstractSectionType
{
    public function key(): string
    {
        return 'whatsapp';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Form;
    }

    public function fields(): array
    {
        return [
            new PhoneField('phone', 'sections.fields.whatsapp_phone', hint: 'sections.hints.whatsapp_phone'),
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('text', 'sections.fields.body', maxLength: 300, rows: 2),
            new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
            new TextareaField('message', 'sections.fields.whatsapp_message', hint: 'sections.hints.whatsapp_message', maxLength: 500, rows: 3),
        ];
    }

    public function variants(): array
    {
        return ['band', 'floating'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $line = fn (string $key): string => (string) __("sections.defaults.whatsapp.{$key}", [], $locale->value);

        return [
            'phone' => null,
            'title' => $line('title'),
            'text' => $line('text'),
            'button_label' => $line('button_label'),
            'message' => $line('message'),
        ];
    }

    /**
     * The wa.me link with the message, or null without a usable number.
     *
     * @return array{whatsapp: string|null}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return ['whatsapp' => $this->link($content, $site)];
    }

    /**
     * The wa.me link to the section's number (else the profile's public phone), with the
     * pre-filled message of the page language; null without a usable number.
     *
     * @param  array<string, mixed>  $content  one language's content
     */
    public function link(array $content, SiteContext $site): ?string
    {
        $phone = is_string($content['phone'] ?? null) && $content['phone'] !== ''
            ? PhoneField::normalize($content['phone'])
            : PhoneField::normalize($site->profile?->publicPhone);
        $message = is_string($content['message'] ?? null) ? trim($content['message']) : '';

        return WhatsAppSummary::link($phone, $message);
    }
}
