<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Enums\LeadPriority;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Lead;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The leads list's filters and search (P3-01), read from the query string so
 * they combine, survive pagination and can be shared as a link. The pipeline
 * board uses the same filters except the status, which is its columns.
 *
 * A value that is not one of the choices offered (a website without leads,
 * another workspace's tag, a malformed date) is ignored, never an error.
 * Without a status the list shows the open leads, newest first. The follow-up
 * filter (due: today or overdue, P3-05) keeps open leads whose follow-up is due
 * later today in the owner's time zone, or has passed.
 *
 * The search matches the lead's contact (ContactSearch). Every query runs
 * through the workspace scope of Lead and Contact.
 */
final readonly class LeadFilters
{
    /** The status filter's value for every status but Won and Lost; the default. */
    public const string OPEN = 'open';

    /** The status filter's value for every status. */
    public const string ALL = 'all';

    /** The follow-up filter (P3-05): due later today, in the owner's time zone. */
    public const string DUE_TODAY = 'today';

    /** The follow-up filter (P3-05): the follow-up time has passed. */
    public const string DUE_OVERDUE = 'overdue';

    public const int SEARCH_MAX_LENGTH = ContactSearch::MAX_LENGTH;

    /**
     * @param  LeadStatus|string  $status  a status, OPEN or ALL
     * @param  CarbonImmutable|null  $from  the first day, in the owner's time zone
     * @param  CarbonImmutable|null  $to  the last day, in the owner's time zone
     * @param  string|null  $due  DUE_TODAY, DUE_OVERDUE or null
     * @param  string  $timezone  the owner's, for "today"
     * @param  string|null  $formId  the section whose form the lead was sent with (S27)
     */
    public function __construct(
        public LeadStatus|string $status = self::OPEN,
        public ?string $websiteId = null,
        public ?string $serviceId = null,
        public ?string $tagId = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public ?string $search = null,
        public ?string $due = null,
        public string $timezone = LocalizedFormatter::DEFAULT_TIMEZONE,
        public ?LeadSource $source = null,
        public ?LeadPriority $priority = null,
        public ?string $formId = null,
    ) {}

    /**
     * @param  list<string>  $websiteIds  the websites offered in the filter
     * @param  list<string>  $serviceIds  the services offered in the filter
     * @param  list<string>  $tagIds  the workspace's tags
     * @param  list<string>  $formIds  the forms offered in the filter
     */
    public static function fromRequest(Request $request, array $websiteIds, array $serviceIds, array $tagIds, string $timezone, array $formIds = []): self
    {
        $choice = static function (string $key, array $choices) use ($request): ?string {
            $value = $request->query($key);

            return is_string($value) && in_array($value, $choices, true) ? $value : null;
        };

        $status = $request->query('status');
        $status = is_string($status) ? (LeadStatus::tryFrom($status) ?? ($status === self::ALL ? self::ALL : self::OPEN)) : self::OPEN;

        $due = $request->query('due');
        $due = is_string($due) && in_array($due, [self::DUE_TODAY, self::DUE_OVERDUE], true) ? $due : null;

        return new self(
            status: $status,
            websiteId: $choice('website', $websiteIds),
            serviceId: $choice('service', $serviceIds),
            tagId: $choice('tag', $tagIds),
            from: self::day($request->query('from'), $timezone),
            to: self::day($request->query('to'), $timezone),
            search: ContactSearch::clean($request->query('q')),
            due: $due,
            timezone: $timezone,
            source: LeadSource::tryFrom((string) $choice('source', array_column(LeadSource::cases(), 'value'))),
            priority: LeadPriority::tryFrom((string) $choice('priority', array_column(LeadPriority::cases(), 'value'))),
            formId: $choice('form', $formIds),
        );
    }

    /**
     * Narrows a leads query by every filter but the status.
     *
     * @param  Builder<Lead>  $query
     * @return Builder<Lead>
     */
    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->websiteId !== null, fn (Builder $query): Builder => $query->where('website_id', $this->websiteId))
            ->when($this->formId !== null, fn (Builder $query): Builder => $query->whereHas('submission', fn (Builder $submission): Builder => $submission->where('section_id', $this->formId)))
            ->when($this->serviceId !== null, fn (Builder $query): Builder => $query->where('service_id', $this->serviceId))
            ->when($this->source !== null, fn (Builder $query): Builder => $query->where('source', $this->source))
            ->when($this->priority !== null, fn (Builder $query): Builder => $query->where('priority', $this->priority))
            ->when($this->tagId !== null, fn (Builder $query): Builder => $query->where(fn (Builder $tagged): Builder => $tagged
                ->whereHas('tags', fn (Builder $tag): Builder => $tag->whereKey($this->tagId))
                ->orWhereHas('contact', fn (Builder $contact): Builder => $contact
                    ->withTrashed()
                    ->whereHas('tags', fn (Builder $tag): Builder => $tag->whereKey($this->tagId)))))
            ->when($this->from !== null, fn (Builder $query): Builder => $query->where('created_at', '>=', $this->from?->startOfDay()->utc()))
            ->when($this->to !== null, fn (Builder $query): Builder => $query->where('created_at', '<', $this->to?->addDay()->startOfDay()->utc()))
            ->when($this->search !== null, fn (Builder $query): Builder => $this->applySearch($query, (string) $this->search))
            ->when($this->due !== null, fn (Builder $query): Builder => $this->applyDue($query));
    }

    /**
     * Narrows a leads query by the status filter.
     *
     * @param  Builder<Lead>  $query
     * @return Builder<Lead>
     */
    public function applyStatus(Builder $query): Builder
    {
        return match (true) {
            $this->status instanceof LeadStatus => $query->where('status', $this->status),
            $this->status === self::OPEN => $query->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost]),
            default => $query,
        };
    }

    /**
     * True when anything narrows the list besides the default open status.
     */
    public function narrows(): bool
    {
        return $this->status !== self::OPEN || $this->narrowsBesidesStatus();
    }

    /**
     * True when a filter other than the status is set.
     */
    public function narrowsBesidesStatus(): bool
    {
        return $this->websiteId !== null
            || $this->serviceId !== null
            || $this->formId !== null
            || $this->tagId !== null
            || $this->source !== null
            || $this->priority !== null
            || $this->from !== null
            || $this->to !== null
            || $this->search !== null
            || $this->due !== null;
    }

    /**
     * How many filters besides the status and the search are set, for the
     * phone layout's "Filters (2)" button.
     */
    public function panelCount(): int
    {
        return count(array_filter([$this->websiteId, $this->formId, $this->serviceId, $this->tagId, $this->source, $this->priority, $this->from, $this->to], static fn (mixed $value): bool => $value !== null));
    }

    public function statusValue(): string
    {
        return $this->status instanceof LeadStatus ? $this->status->value : $this->status;
    }

    /**
     * The query string for these filters, with the given changes, for links.
     * The default status is left out.
     *
     * @param  array<string, string|null>  $changes
     * @return array<string, string>
     */
    public function query(array $changes = []): array
    {
        $query = [
            'status' => $this->statusValue() === self::OPEN ? null : $this->statusValue(),
            'q' => $this->search,
            'website' => $this->websiteId,
            'form' => $this->formId,
            'service' => $this->serviceId,
            'tag' => $this->tagId,
            'source' => $this->source?->value,
            'priority' => $this->priority?->value,
            'from' => $this->from?->toDateString(),
            'to' => $this->to?->toDateString(),
            'due' => $this->due,
        ];

        foreach ($changes as $key => $value) {
            $query[$key] = $key === 'status' && $value === self::OPEN ? null : $value;
        }

        return array_filter($query, static fn (?string $value): bool => $value !== null && $value !== '');
    }

    /**
     * Open leads whose follow-up is due later today, or has passed.
     *
     * @param  Builder<Lead>  $query
     * @return Builder<Lead>
     */
    private function applyDue(Builder $query): Builder
    {
        $now = CarbonImmutable::now();

        $query->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost]);

        return $this->due === self::DUE_OVERDUE
            ? $query->where('next_follow_up_at', '<', $now)
            : $query->where('next_follow_up_at', '>=', $now)->where('next_follow_up_at', '<=', CarbonImmutable::now($this->timezone)->endOfDay()->utc());
    }

    /**
     * @param  Builder<Lead>  $query
     * @return Builder<Lead>
     */
    private function applySearch(Builder $query, string $search): Builder
    {
        return $query->whereHas('contact', static fn (Builder $contact): Builder => ContactSearch::apply($contact->withTrashed(), $search));
    }

    private static function day(mixed $value, string $timezone): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $value, $timezone);

        return $day instanceof CarbonImmutable && $day->toDateString() === $value ? $day : null;
    }
}
