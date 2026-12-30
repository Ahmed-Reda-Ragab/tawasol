<?php

declare(strict_types=1);

namespace App\Modules\Directory\Actions;

use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Directory\DTOs\QuoteDetails;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Sites\DTOs\FormScreening;
use Throwable;

/**
 * Hands one visitor's request to each professional they chose, as an ordinary lead of that
 * professional's own workspace. Nobody learns who else was asked.
 */
final class SendQuoteRequest
{
    public const string FORM_TYPE = 'quote_request';

    public function __construct(
        private readonly Intake $intake,
        private readonly DirectoryCatalog $catalog,
    ) {}

    /**
     * How many professionals got the request. One that fails is reported and does not stop the others.
     *
     * @param  list<DirectoryListing>  $listings
     */
    public function handle(array $listings, QuoteDetails $details, FormScreening $screening, ?string $ipHash, ?string $userAgent): int
    {
        $answers = $this->answers($details);
        $sent = 0;

        foreach ($listings as $listing) {
            try {
                $this->intake->record(new IntakeSubmission(
                    workspaceId: $listing->workspace_id,
                    websiteId: $listing->website_id,
                    formType: self::FORM_TYPE,
                    locale: $details->locale->value,
                    pageId: null,
                    sectionId: null,
                    serviceId: null,
                    answers: $answers,
                    name: $details->name,
                    email: $details->email,
                    phone: $details->phone,
                    message: $details->details,
                    ipHash: $ipHash,
                    userAgent: $userAgent,
                    spamVerdict: $screening->verdict,
                    spamReason: $screening->spamReason,
                ));
                $sent++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $sent;
    }

    /**
     * @return list<array{key: string, label: string, value: string, type: string}>
     */
    private function answers(QuoteDetails $details): array
    {
        $label = static fn (string $key): string => (string) __($key, [], $details->locale->value);

        return array_values(array_filter([
            ['key' => 'category', 'label' => $label('directory.fields.category'), 'value' => $this->catalog->category($details->category, $details->locale), 'type' => 'text'],
            ['key' => 'governorate', 'label' => $label('directory.fields.governorate'), 'value' => $details->governorate === null ? '' : $this->catalog->governorate($details->governorate, $details->locale), 'type' => 'text'],
            ['key' => 'message', 'label' => $label('directory.quote.details'), 'value' => $details->details, 'type' => 'textarea'],
            ['key' => 'budget', 'label' => $label('forms.fields.budget'), 'value' => (string) $details->budget, 'type' => 'text'],
            ['key' => 'name', 'label' => $label('forms.fields.name'), 'value' => $details->name, 'type' => 'text'],
            ['key' => 'phone', 'label' => $label('forms.fields.phone'), 'value' => (string) $details->phone, 'type' => 'phone'],
            ['key' => 'email', 'label' => $label('forms.fields.email'), 'value' => (string) $details->email, 'type' => 'email'],
        ], static fn (array $answer): bool => $answer['value'] !== ''));
    }
}
