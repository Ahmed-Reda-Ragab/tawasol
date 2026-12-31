<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\DTOs\RequestedPackage;
use App\Modules\Catalog\DTOs\ServiceCard;
use App\Modules\Crm\Actions\ChangeLeadStatus;
use App\Modules\Crm\Actions\CreateManualLead;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Http\Requests\StoreLeadRequest;
use App\Modules\Crm\Http\Requests\UpdateLeadRequest;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Crm\Services\AnswerText;
use App\Modules\Crm\Services\ContactLinks;
use App\Modules\Crm\Services\EloquentFollowUps;
use App\Modules\Crm\Services\LeadFilterChoices;
use App\Modules\Crm\Services\OwnerTimezone;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The leads inbox (P1-13, P3-01): the list with its filters and search, a lead
 * added by hand (P3-06), one lead with its answers, source, tags and timeline,
 * and its status change, which the pipeline board uses too. Spam never reaches
 * it: spam submissions make no lead.
 */
class LeadController extends Controller
{
    private const int PER_PAGE = 20;

    public function index(Request $request, LeadFilterChoices $choices, EloquentFollowUps $followUps): View
    {
        Gate::authorize('viewAny', Lead::class);

        ['filters' => $filters, 'websites' => $websiteNames, 'forms' => $formNames, 'services' => $serviceNames, 'tags' => $tags] = $choices->read($request);

        $filtered = $filters->apply(Lead::query());

        /** @var array<string, int> $counts */
        $counts = (clone $filtered)->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();

        $listed = $filters->applyStatus(clone $filtered)
            ->with([
                'contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed(),
                'contact.tags',
                'tags',
            ]);

        $leads = ($filters->due !== null ? $listed->orderBy('next_follow_up_at') : $listed->orderByDesc('created_at'))
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $openCount = array_sum(array_map(
            static fn (LeadStatus $status): int => $counts[$status->value] ?? 0,
            array_filter(LeadStatus::cases(), static fn (LeadStatus $status): bool => ! $status->isClosed()),
        ));

        return view('leads.index', [
            'leads' => $leads,
            'statuses' => LeadStatus::cases(),
            'filters' => $filters,
            'statusCounts' => $counts,
            'openCount' => $openCount,
            'totalCount' => array_sum($counts),
            'hasLeads' => $filters->narrowsBesidesStatus() ? Lead::query()->exists() : array_sum($counts) > 0,
            'websiteNames' => $websiteNames,
            'formNames' => $formNames,
            'serviceNames' => $serviceNames,
            'tags' => $tags,
            'followUpCounts' => $followUps->counts(),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    /**
     * The quick-add form (P3-06), one column so it works on a phone.
     */
    public function create(ServiceCatalog $services): View
    {
        Gate::authorize('create', Lead::class);

        return view('leads.create', [
            'services' => collect($services->active(Locale::current()))
                ->mapWithKeys(static fn (ServiceCard $service): array => [$service->id => $service->name])
                ->all(),
            'statuses' => LeadStatus::cases(),
        ]);
    }

    public function store(StoreLeadRequest $request, CreateManualLead $create): RedirectResponse
    {
        Gate::authorize('create', Lead::class);

        /** @var User $member */
        $member = $request->user();

        $lead = $create->handle(
            $member,
            (string) $request->text('name'),
            $request->text('phone'),
            $request->text('email'),
            $request->text('service'),
            $request->text('note'),
            $request->status(),
            $request->source(),
        );

        return to_route('leads.show', $lead)->with('status', __('crm.manual.created'));
    }

    public function show(Lead $lead, WebsiteDirectory $websites, ServiceCatalog $services, CurrentWorkspace $workspace, OwnerTimezone $timezone): View
    {
        Gate::authorize('view', $lead);

        $lead->load([
            'contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed(),
            'contact.tags',
            'submission.media',
            'activities.actor',
            'activities.note',
            'tags',
        ]);

        $contact = $lead->contact;
        $visitorLocale = Locale::tryFrom((string) $lead->submission?->locale) ?? Locale::tryFrom((string) $contact->locale);
        $format = LocalizedFormatter::current();

        return view('leads.show', [
            'lead' => $lead,
            'contact' => $contact,
            'answers' => $this->answers($lead),
            'filesIssue' => $lead->submission?->files_issue,
            'package' => RequestedPackage::fromArray($lead->package),
            'links' => [
                'call' => ContactLinks::call($contact->phone_e164, $contact->phone),
                'whatsapp' => ContactLinks::whatsapp($contact->phone_e164, $contact->name, ($visitorLocale ?? Locale::current())->value),
                'email' => ContactLinks::email($contact->email),
            ],
            'source' => $this->source($lead, $visitorLocale, $websites, $services, $format),
            'statuses' => LeadStatus::cases(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'currency' => $workspace->require()->currency,
            'timezone' => $timezone->current(),
            'format' => $format,
        ]);
    }

    /**
     * The status change from the lead's page and the pipeline board. A fetch
     * (Accept: application/json) gets the lead's new state; a plain form goes
     * back to the page it came from, the lead's page by default.
     */
    public function update(UpdateLeadRequest $request, Lead $lead, ChangeLeadStatus $changeStatus): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $lead);

        /** @var User $member */
        $member = $request->user();

        $changeStatus->handle($lead, $request->status(), $member, $request->lostReason(), $request->valueInMinorUnits(), $request->lostReasonCode());

        if ($request->expectsJson()) {
            $lead->loadMissing(['contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed()]);

            return response()->json([
                'message' => __('crm.board.moved', ['name' => $lead->contact->displayName(), 'status' => $lead->status->label()]),
                'lead' => [
                    'id' => $lead->id,
                    'status' => $lead->status->value,
                    'status_label' => $lead->status->label(),
                    'value' => $lead->formattedValue(),
                    'lost_reason_code' => $lead->lost_reason_code?->value,
                    'lost_reason' => $lead->lost_reason,
                ],
            ]);
        }

        return redirect()->back(fallback: route('leads.show', $lead))->with('status', __('crm.status_updated'));
    }

    /**
     * The answers as the visitor saw them, with their stored labels; the message
     * alone for a lead without a submission. A question that takes files (S27) lists the kept
     * ones to download, and their names as text when some were not kept.
     *
     * @return list<array{label: string, text: string|null, ltr: bool, long: bool, files: list<array{name: string, size: string, url: string}>}>
     */
    private function answers(Lead $lead): array
    {
        $answers = $lead->submission !== null ? $lead->submission->answers : [];

        if ($answers === [] && filled($lead->message)) {
            return [['label' => __('crm.show.message'), 'text' => $lead->message, 'ltr' => false, 'long' => true, 'files' => []]];
        }

        return array_map(fn (array $answer): array => [
            'label' => $answer['label'] !== '' ? $answer['label'] : Str::headline($answer['key']),
            'text' => AnswerText::format($answer['value']),
            'ltr' => in_array($answer['type'], ['email', 'phone', 'tel', 'url'], true),
            'long' => $answer['type'] === 'textarea',
            'files' => $answer['type'] === 'file' ? $this->files($lead, $answer['key']) : [],
        ], $answers);
    }

    /**
     * The kept files of one answer.
     *
     * @return list<array{name: string, size: string, url: string}>
     */
    private function files(Lead $lead, string $key): array
    {
        $files = [];

        foreach ($lead->submission?->getMedia(FormSubmission::FILES, [FormSubmission::FILE_FIELD => $key]) ?? [] as $file) {
            $files[] = ['name' => $file->name, 'size' => $file->human_readable_size, 'url' => route('leads.files.show', [$lead, (string) $file->uuid])];
        }

        return $files;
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
            ['label' => __('crm.details.source'), 'value' => $lead->source->label(), 'ltr' => false],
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
