<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Crm\Actions\ChangeLeadStatus;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Http\Requests\UpdateLeadRequest;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Services\AnswerText;
use App\Modules\Crm\Services\ContactLinks;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The leads inbox (P1-13): the list with its status and website filters, one
 * lead with its answers, source and timeline, and its status change.
 * Spam never reaches it: spam submissions make no lead.
 */
class LeadController extends Controller
{
    private const int PER_PAGE = 20;

    public function index(Request $request, WebsiteDirectory $websites): View
    {
        Gate::authorize('viewAny', Lead::class);

        $websiteNames = $websites->names(
            Lead::query()->whereNotNull('website_id')->distinct()->pluck('website_id')->all(),
        );
        asort($websiteNames);

        $websiteId = $request->query('website');
        $websiteId = is_string($websiteId) && array_key_exists($websiteId, $websiteNames) ? $websiteId : null;
        $status = LeadStatus::tryFrom((string) $request->query('status'));

        $inWebsite = Lead::query()->when($websiteId !== null, static fn (Builder $query): Builder => $query->where('website_id', $websiteId));

        /** @var array<string, int> $counts */
        $counts = (clone $inWebsite)->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();

        $leads = (clone $inWebsite)
            ->with(['contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed()])
            ->when($status !== null, static fn (Builder $query): Builder => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('leads.index', [
            'leads' => $leads,
            'statuses' => LeadStatus::cases(),
            'status' => $status,
            'statusCounts' => $counts,
            'totalCount' => array_sum($counts),
            'websiteNames' => $websiteNames,
            'websiteId' => $websiteId,
            'isFiltered' => $status !== null || $websiteId !== null,
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function show(Lead $lead, WebsiteDirectory $websites, ServiceCatalog $services): View
    {
        Gate::authorize('view', $lead);

        $lead->load([
            'contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed(),
            'submission',
            'activities.actor',
        ]);

        $contact = $lead->contact;
        $visitorLocale = Locale::tryFrom((string) $lead->submission?->locale) ?? Locale::tryFrom((string) $contact->locale);
        $format = LocalizedFormatter::current();

        return view('leads.show', [
            'lead' => $lead,
            'contact' => $contact,
            'answers' => $this->answers($lead),
            'links' => [
                'call' => ContactLinks::call($contact->phone_e164, $contact->phone),
                'whatsapp' => ContactLinks::whatsapp($contact->phone_e164, $contact->name, ($visitorLocale ?? Locale::current())->value),
                'email' => ContactLinks::email($contact->email),
            ],
            'source' => $this->source($lead, $visitorLocale, $websites, $services, $format),
            'statuses' => LeadStatus::cases(),
            'format' => $format,
        ]);
    }

    public function update(UpdateLeadRequest $request, Lead $lead, ChangeLeadStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('update', $lead);

        /** @var User $member */
        $member = $request->user();

        $changeStatus->handle($lead, $request->status(), $member);

        return to_route('leads.show', $lead)->with('status', __('crm.status_updated'));
    }

    /**
     * The answers as the visitor saw them, with their stored labels; the message
     * alone for a lead without a submission.
     *
     * @return list<array{label: string, text: string|null, ltr: bool, long: bool}>
     */
    private function answers(Lead $lead): array
    {
        $answers = $lead->submission !== null ? $lead->submission->answers : [];

        if ($answers === [] && filled($lead->message)) {
            return [['label' => __('crm.show.message'), 'text' => $lead->message, 'ltr' => false, 'long' => true]];
        }

        return array_map(static fn (array $answer): array => [
            'label' => $answer['label'] !== '' ? $answer['label'] : Str::headline($answer['key']),
            'text' => AnswerText::format($answer['value']),
            'ltr' => in_array($answer['type'], ['email', 'phone', 'tel', 'url'], true),
            'long' => $answer['type'] === 'textarea',
        ], $answers);
    }

    /**
     * Where the lead came from, in display order; unknown items are left out.
     *
     * @return list<array{label: string, value: string, ltr: bool}>
     */
    private function source(Lead $lead, ?Locale $visitorLocale, WebsiteDirectory $websites, ServiceCatalog $services, LocalizedFormatter $format): array
    {
        $submission = $lead->submission;
        $websiteId = $lead->website_id ?? $submission?->website_id;
        $sectionName = $submission?->section_id !== null ? $websites->sectionName($submission->section_id) : null;

        $rows = [
            ['label' => __('crm.show.website'), 'value' => $websiteId !== null ? ($websites->names([$websiteId])[$websiteId] ?? __('crm.removed_website')) : null, 'ltr' => false],
            ['label' => __('crm.show.section'), 'value' => $sectionName, 'ltr' => false],
            ['label' => __('crm.show.service'), 'value' => $this->serviceName($lead->service_id, $services), 'ltr' => false],
            ['label' => __('crm.show.language'), 'value' => $visitorLocale?->nativeName(), 'ltr' => false],
            ['label' => __('crm.show.referrer'), 'value' => $submission?->referrer, 'ltr' => true],
            ...array_map(static fn (string $key): array => [
                'label' => __('crm.show.utm.'.$key),
                'value' => $submission?->getAttribute($key),
                'ltr' => false,
            ], FormSubmission::UTM_KEYS),
            ['label' => __('crm.show.received_at'), 'value' => $format->dateTime($lead->created_at ?? now()), 'ltr' => false],
        ];

        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => is_string($row['value']) && $row['value'] !== '',
        ));
    }

    /**
     * The service's name in the dashboard language, else in another one; null
     * when it is paused or deleted (the catalog lists active services only).
     */
    private function serviceName(?string $serviceId, ServiceCatalog $services): ?string
    {
        if ($serviceId === null) {
            return null;
        }

        $current = Locale::current();
        $languages = [$current, ...array_filter(Locale::cases(), static fn (Locale $locale): bool => $locale !== $current)];

        foreach ($languages as $locale) {
            $card = $services->active($locale, [$serviceId], 1)[0] ?? null;

            if ($card !== null) {
                return $card->name;
            }
        }

        return null;
    }
}
