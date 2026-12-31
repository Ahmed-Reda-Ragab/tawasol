<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\DTOs\SiteContext;

/**
 * «اطلب خدمة / عرض سعر»: a quote request (form_type service_request). The visitor picks a
 * service from the catalog, describes the work, and gives a budget range (the owner's own
 * ranges), a timeline and their contact details.
 *
 * "form" asks everything at once. "steps" asks it in steps with Alpine (the request, then
 * the contact details, then the custom questions if any); without JavaScript it is one
 * long form. A service can be chosen in advance with ?service={id} on the page, or by a
 * link with data-request-service="{id}" (P1-45's "Request this service" buttons).
 */
final class ServiceRequestSection extends FormSectionType
{
    /**
     * The steps of the "steps" layout: a title (forms.steps.*) and the fields it asks.
     * The custom questions get a step of their own; the consent box ends the last step.
     *
     * @var list<array{title: string, fields: list<string>}>
     */
    public const array STEPS = [
        ['title' => 'request', 'fields' => [VisitorField::SERVICE, VisitorField::MESSAGE, VisitorField::BUDGET, VisitorField::TIMELINE]],
        ['title' => 'details', 'fields' => [VisitorField::NAME, VisitorField::PHONE, VisitorField::EMAIL, VisitorField::COMPANY, VisitorField::PREFERRED_CONTACT]],
    ];

    public function key(): string
    {
        return 'service_request';
    }

    public function formType(): string
    {
        return 'service_request';
    }

    public function standardFields(): array
    {
        return [
            VisitorField::service()->withDefaults(true, false),
            VisitorField::message()->labelled('forms.fields.details')->withDefaults(true, true),
            VisitorField::budget()->withDefaults(true, false),
            VisitorField::timeline()->withDefaults(true, false),
            VisitorField::name(),
            VisitorField::phone()->withDefaults(true, true),
            VisitorField::email()->withDefaults(true, false),
            VisitorField::company()->withDefaults(false, false),
            VisitorField::preferredContact()->withDefaults(false, false),
            VisitorField::consent()->withDefaults(false, false),
        ];
    }

    protected function offersReadyForms(): bool
    {
        return true;
    }

    public function variants(): array
    {
        return ['form', 'steps'];
    }

    /**
     * The steps of the "steps" layout, titled in the page language.
     *
     * @return array{steps: list<array{title: string, fields: list<string>}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return ['steps' => array_map(static fn (array $step): array => [
            'title' => (string) __("forms.steps.{$step['title']}", [], $site->locale->value),
            'fields' => $step['fields'],
        ], self::STEPS)];
    }
}
