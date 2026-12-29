<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Lang;

/**
 * The rows of the contacts and leads CSV exports (P3-13), in the dashboard language and the
 * owner's time zone, oldest first (ULID order), read in chunks. Reads through the workspace
 * scope, so call it inside the workspace.
 *
 * Every cell goes through cell(): a value that a spreadsheet would run as a formula (it
 * starts with =, +, -, @, a tab or a carriage return) gets a leading apostrophe, so Excel
 * and Sheets show it as text. The file itself is UTF-8 with a byte order mark, so Excel
 * shows Arabic correctly.
 */
final class CrmCsvExport
{
    public const string CONTACTS = 'contacts';

    public const string LEADS = 'leads';

    public const array DATASETS = [self::CONTACTS, self::LEADS];

    /**
     * What a spreadsheet reads as the start of a formula.
     *
     * @var list<string>
     */
    private const array FORMULA_STARTS = ['=', '+', '-', '@', "\t", "\r"];

    private const int CHUNK = 500;

    /** @var array<string, string>|null */
    private ?array $websiteNames = null;

    public function __construct(private readonly WebsiteDirectory $websites) {}

    /**
     * A value as a safe CSV cell.
     */
    public static function cell(string|int|null $value): string
    {
        $text = (string) $value;

        return $text !== '' && in_array($text[0], self::FORMULA_STARTS, true) ? "'".$text : $text;
    }

    /**
     * How many rows the dataset has.
     */
    public function count(string $dataset): int
    {
        return $dataset === self::CONTACTS ? Contact::query()->count() : Lead::query()->count();
    }

    /**
     * The header row and then one row per contact or lead, every cell safe.
     *
     * @return iterable<list<string>>
     */
    public function rows(string $dataset, string $timezone): iterable
    {
        $rows = $dataset === self::CONTACTS ? $this->contacts($timezone) : $this->leads($timezone);

        foreach ($rows as $row) {
            yield array_map(self::cell(...), $row);
        }
    }

    /**
     * @return iterable<list<string|int|null>>
     */
    private function contacts(string $timezone): iterable
    {
        yield array_map(static fn (string $column): string => __('data.csv.contacts.'.$column), [
            'name', 'email', 'phone', 'phone_e164', 'language', 'stage', 'source', 'website', 'first_seen', 'last_activity', 'leads',
        ]);

        foreach (Contact::query()->withCount('leads')->lazyById(self::CHUNK) as $contact) {
            yield [
                $contact->name,
                $contact->email,
                $contact->phone,
                $contact->phone_e164,
                $contact->locale,
                $this->label('data.csv.stages.', $contact->lifecycle_stage->value),
                $this->label('data.csv.origins.', $contact->source_origin->value),
                $this->websiteName($contact->source_website_id),
                $this->time($contact->first_seen_at, $timezone),
                $this->time($contact->last_activity_at, $timezone),
                (int) $contact->getAttribute('leads_count'),
            ];
        }
    }

    /**
     * @return iterable<list<string|int|null>>
     */
    private function leads(string $timezone): iterable
    {
        yield array_map(static fn (string $column): string => __('data.csv.leads.'.$column), [
            'received', 'status', 'form', 'name', 'email', 'phone', 'website', 'message', 'source', 'status_changed',
        ]);

        $leads = Lead::query()
            ->with(['contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed()])
            ->lazyById(self::CHUNK);

        foreach ($leads as $lead) {
            yield [
                $this->time($lead->created_at, $timezone),
                $lead->status->label(),
                $lead->form_type instanceof FormType ? $lead->form_type->label() : null,
                $lead->contact->name,
                $lead->contact->email,
                $lead->contact->phone,
                $this->websiteName($lead->website_id),
                $lead->message,
                $this->label('data.csv.origins.', $lead->origin->value),
                $this->time($lead->status_changed_at, $timezone),
            ];
        }
    }

    private function websiteName(?string $websiteId): ?string
    {
        if ($websiteId === null) {
            return null;
        }

        $this->websiteNames ??= $this->websites->names(array_values(array_unique([
            ...Lead::query()->whereNotNull('website_id')->distinct()->pluck('website_id')->all(),
            ...Contact::query()->whereNotNull('source_website_id')->distinct()->pluck('source_website_id')->all(),
        ])));

        return $this->websiteNames[$websiteId] ?? __('crm.removed_website');
    }

    private function time(?CarbonInterface $time, string $timezone): ?string
    {
        return $time?->copy()->setTimezone($timezone)->format('Y-m-d H:i');
    }

    /**
     * The label of a stored key, or the key itself when it has none yet.
     */
    private function label(string $prefix, string $key): string
    {
        return Lang::has($prefix.$key) ? __($prefix.$key) : $key;
    }
}
