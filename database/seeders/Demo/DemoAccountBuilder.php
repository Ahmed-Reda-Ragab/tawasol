<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Analytics\Models\SiteDailyStat;
use App\Modules\Billing\Actions\ConfirmManualPayment;
use App\Modules\Billing\Actions\StartCheckout;
use App\Modules\Billing\Actions\StartTrial;
use App\Modules\Billing\Models\Plan;
use App\Modules\Catalog\Actions\SaveService;
use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Actions\AddNote;
use App\Modules\Crm\Actions\ChangeAppointmentStatus;
use App\Modules\Crm\Actions\ChangeLeadStatus;
use App\Modules\Crm\Actions\ConfirmAppointment;
use App\Modules\Crm\Actions\CreateManualLead;
use App\Modules\Crm\Actions\SaveTag;
use App\Modules\Crm\Actions\SetFollowUp;
use App\Modules\Crm\Actions\SyncTags;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Crm\DTOs\IntakeAppointment;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Directory\Actions\JoinDirectory;
use App\Modules\Directory\DTOs\DirectoryChoice;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Profile\Actions\OpenProfile;
use App\Modules\Profile\Actions\SaveCertification;
use App\Modules\Profile\Actions\SaveEducation;
use App\Modules\Profile\Actions\SaveExperience;
use App\Modules\Profile\Actions\SaveLocation;
use App\Modules\Profile\Actions\SaveProfileCv;
use App\Modules\Profile\Actions\SaveProject;
use App\Modules\Profile\Actions\SaveSkill;
use App\Modules\Profile\Actions\UpdateProfile;
use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\Location;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use App\Modules\Reviews\Actions\PublishReview;
use App\Modules\Reviews\Actions\RequestReview;
use App\Modules\Reviews\Actions\SubmitReview;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\RemoveSection;
use App\Modules\Sites\Actions\UpdateAutoReply;
use App\Modules\Sites\Actions\UpdateHeaderAction;
use App\Modules\Sites\Actions\UpdateSection;
use App\Modules\Sites\Actions\UpdateWebsiteStyle;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\PublishProblem;
use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Exceptions\WebsiteNotPublishable;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Builds one demo account from a persona (see Personas): the owner and their workspace, the
 * plan, the profile and its lists, the services, the websites with their sections, pictures,
 * style and settings, published, then the leads, appointments, notes, tags and visits a few
 * weeks of real use would leave. Everything goes through the app's own actions, so the demo
 * shows exactly what an owner would see.
 *
 * Section content is written once with bilingual leaves (['ar' => …, 'en' => …]); a string
 * "img:kind:seed[:palette]" anywhere in it becomes a picture from DemoImages, uploaded to the
 * website's media library, and "svc:N" becomes the id of the persona's Nth service.
 */
final class DemoAccountBuilder
{
    /** @var array<string, string> image token => media uuid, for the website being built */
    private array $media = [];

    /** @var array<string, Tag> tag name => tag, for the workspace being built */
    private array $tags = [];

    /** @var list<Service> the workspace's services, in the persona's order */
    private array $services = [];

    public function __construct(
        private readonly DemoImages $images,
        private readonly DemoCv $cvs,
        private readonly User $staff,
        private readonly CarbonImmutable $today,
    ) {}

    /**
     * @param  array<string, mixed>  $persona
     */
    public function build(array $persona): User
    {
        $this->tags = [];
        $this->services = [];

        /** @var array{name: string, email: string, locale: string} $account */
        $account = $persona['user'];
        $owner = $this->owner($account, (string) $persona['workspace'], (string) ($persona['timezone'] ?? 'Africa/Cairo'));
        $workspace = Workspace::query()->where('owner_id', $owner->id)->firstOrFail();

        app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($persona, $owner): void {
            $this->plan($persona['plan'] ?? 'free', $owner);
            $this->profile($owner, $persona);
            $this->services(is_array($persona['services'] ?? null) ? $persona['services'] : []);

            foreach (is_array($persona['websites'] ?? null) ? $persona['websites'] : [] as $definition) {
                $website = $this->website($owner, $definition);

                if (($definition['publish'] ?? true) === true) {
                    $this->visits($website, (int) ($definition['daily_visits'] ?? 25));
                }

                foreach (is_array($definition['leads'] ?? null) ? $definition['leads'] : [] as $lead) {
                    $this->lead($owner, $website, $lead);
                }
            }

            foreach (is_array($persona['manual_leads'] ?? null) ? $persona['manual_leads'] : [] as $lead) {
                $this->manualLead($owner, $lead);
            }
        });

        return $owner;
    }

    /**
     * The website in the professionals directory, marked as a demo so production never shows it.
     */
    private function listInDirectory(Website $website): void
    {
        $category = match ($website->preset_key) {
            'freelancer' => 'design',
            'portfolio' => 'photography',
            'cv' => 'development',
            default => app(DirectoryCatalog::class)->suggestedFor($website->preset_key) ?? 'other',
        };

        app(JoinDirectory::class)->handle($website->id, new DirectoryChoice($category, 'cairo', worksOnline: $category !== 'medicine'))
            ->forceFill(['is_demo' => true])
            ->save();
    }

    /**
     * The owner and their workspace, made the way sign-up makes them, with the email verified
     * and the terms accepted.
     *
     * @param  array{name: string, email: string, locale: string}  $account
     */
    private function owner(array $account, string $workspaceName, string $timezone): User
    {
        return DB::transaction(function () use ($account, $workspaceName, $timezone): User {
            $user = new User([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make(DemoAccounts::password()),
                'locale' => $account['locale'],
            ]);
            $user->forceFill([
                'email_verified_at' => $this->today->subDays(60),
                'terms_accepted_at' => $this->today->subDays(60),
                'terms_version' => (string) config('legal.version'),
            ])->save();

            $context = app(ProvisionsWorkspaces::class)->provisionFor($user, $workspaceName);
            Workspace::query()->whereKey($context->id)->update([
                'name' => $workspaceName,
                'default_locale' => $account['locale'],
                'timezone' => $timezone,
            ]);

            return $user;
        });
    }

    /**
     * Free (nothing to do), the Pro trial, or a paid plan through a manual payment staff confirm.
     *
     * @param  string|array{plan: string, months: int, currency?: string, paid_days_ago?: int}  $plan
     */
    private function plan(string|array $plan, User $owner): void
    {
        if ($plan === 'free') {
            return;
        }

        if ($plan === 'trial') {
            $this->at(5, fn () => app(StartTrial::class)->handle($owner));

            return;
        }

        if (is_string($plan)) {
            throw new RuntimeException("Unknown demo plan [{$plan}].");
        }

        $this->at($plan['paid_days_ago'] ?? 20, function () use ($plan): void {
            $model = Plan::query()->where('key', $plan['plan'])->firstOrFail();
            ['payment' => $payment] = app(StartCheckout::class)->handle($model, $plan['currency'] ?? 'EGP', $plan['months']);
            app(ConfirmManualPayment::class)->handle($this->staff, $payment, 'Demo: transfer received');
        });
    }

    /**
     * @param  array<string, mixed>  $persona
     */
    private function profile(User $owner, array $persona): void
    {
        /** @var array<string, mixed> $input */
        $input = $persona['profile'];
        $profile = app(OpenProfile::class)->handle($owner);
        $photo = isset($input['photo']) ? $this->images->upload((string) $input['photo']) : null;
        app(UpdateProfile::class)->handle($profile, $input, $photo);

        /** @var array<string, array{title: string, lines: list<string>}> $cvs */
        $cvs = is_array($input['cv'] ?? null) ? $input['cv'] : [];

        foreach ($cvs as $locale => $cv) {
            app(SaveProfileCv::class)->handle($profile->refresh(), Locale::from($locale), $this->cvs->upload($cv['title'], $cv['lines']));
        }

        foreach ($this->listOf($persona, 'experience') as $item) {
            app(SaveExperience::class)->handle(new Experience, $item);
        }

        foreach ($this->listOf($persona, 'education') as $item) {
            app(SaveEducation::class)->handle(new Education, $item);
        }

        foreach ($this->listOf($persona, 'skills') as $item) {
            app(SaveSkill::class)->handle(new Skill, $item);
        }

        foreach ($this->listOf($persona, 'projects') as $item) {
            $cover = isset($item['cover']) ? $this->images->upload((string) $item['cover']) : null;
            app(SaveProject::class)->handle(new Project, $item, $cover);
        }

        foreach ($this->listOf($persona, 'certifications') as $item) {
            app(SaveCertification::class)->handle(new Certification, $item);
        }

        foreach ($this->listOf($persona, 'locations') as $item) {
            app(SaveLocation::class)->handle(new Location, $item, isset($item['hours']));
        }
    }

    /**
     * @param  list<array<string, mixed>>  $services
     */
    private function services(array $services): void
    {
        foreach ($services as $service) {
            $this->services[] = app(SaveService::class)->handle(new Service, [...$service, 'is_active' => $service['is_active'] ?? true]);
        }
    }

    /**
     * Creates the website from its preset, fills and arranges its sections, applies its style
     * and settings, and publishes it at its address.
     *
     * @param  array<string, mixed>  $definition
     */
    private function website(User $owner, array $definition): Website
    {
        $this->media = [];
        $locales = array_map(static fn (string $locale): Locale => Locale::from($locale), (array) $definition['locales']);
        $preset = app(PresetRegistry::class)->find((string) $definition['preset'])
            ?? throw new RuntimeException("Unknown preset [{$definition['preset']}].");

        $website = $this->at(30, fn (): Website => app(CreateWebsite::class)->handle(
            (string) $definition['name'],
            $preset,
            $locales,
            isset($definition['theme']) ? (string) $definition['theme'] : null,
        ));

        foreach ((array) ($definition['sections'] ?? []) as $type => $changes) {
            $this->updateSection($website, $this->section($website, (string) $type), (array) $changes, $locales);
        }

        foreach ((array) ($definition['add'] ?? []) as $addition) {
            $type = app(SectionRegistry::class)->find((string) $addition['type'])
                ?? throw new RuntimeException("Unknown section type [{$addition['type']}].");
            $after = isset($addition['after']) ? $this->lastSection($website, (string) $addition['after']) : null;
            $section = app(AddSection::class)->handle($website, $type, (string) $addition['variant'], $after);
            $this->updateSection($website, $section, Arr::except($addition, ['type', 'after']), $locales);
        }

        // Last, so an added section can take the place of one the preset brought.
        foreach ((array) ($definition['remove'] ?? []) as $type) {
            app(RemoveSection::class)->handle($this->section($website, (string) $type));
        }

        if (isset($definition['style'])) {
            $theme = app(ThemeRegistry::class)->findOrDefault($website->template_key);
            app(UpdateWebsiteStyle::class)->handle($website, $theme, (array) $definition['style']);
        }

        if (isset($definition['header_action'])) {
            app(UpdateHeaderAction::class)->handle($website, HeaderAction::from((string) $definition['header_action']));
        }

        if (isset($definition['auto_reply'])) {
            app(UpdateAutoReply::class)->handle($website->refresh(), true, (array) $definition['auto_reply']);
        }

        $website->refresh()->update(['slug' => (string) $definition['slug']]);

        if (($definition['publish'] ?? true) === true) {
            try {
                $this->at(20, fn () => app(PublishWebsite::class)->handle($website->refresh(), $owner));
            } catch (WebsiteNotPublishable $exception) {
                $problems = array_map(static fn (PublishProblem $problem): string => "{$problem->code}: {$problem->message}", $exception->report?->blocking() ?? []);

                throw new RuntimeException("The demo website [{$website->name}] cannot be published: ".implode('; ', $problems), previous: $exception);
            }

            $this->listInDirectory($website);
        }

        return $website->refresh();
    }

    /**
     * @param  array<string, mixed>  $changes  content (bilingual), variant, tone, in_menu, is_visible
     * @param  list<Locale>  $locales
     */
    private function updateSection(Website $website, PageSection $section, array $changes, array $locales): void
    {
        $update = Arr::only($changes, ['variant', 'in_menu', 'is_visible']);

        if (isset($changes['tone'])) {
            $update['tone'] = SectionTone::from((string) $changes['tone']);
        }

        if (isset($changes['content'])) {
            $content = $this->withReferences($website, (array) $changes['content']);
            $stored = $section->content;
            $update['content'] = [];

            foreach ($locales as $locale) {
                $current = is_array($stored[$locale->value] ?? null) ? $stored[$locale->value] : [];
                $update['content'][$locale->value] = [...$current, ...$this->inLocale($content, $locale->value)];
            }
        }

        app(UpdateSection::class)->handle($website, $section, $update);
    }

    /**
     * The first section of the type on the website.
     */
    private function section(Website $website, string $type): PageSection
    {
        return PageSection::query()->where('website_id', $website->id)->where('type', $type)->orderBy('sort_order')->first()
            ?? throw new RuntimeException("The demo website [{$website->name}] has no [{$type}] section.");
    }

    /**
     * The last section of the type on the website, so a second section added after a type
     * follows the first one added there.
     */
    private function lastSection(Website $website, string $type): PageSection
    {
        return PageSection::query()->where('website_id', $website->id)->where('type', $type)->orderByDesc('sort_order')->first()
            ?? throw new RuntimeException("The demo website [{$website->name}] has no [{$type}] section.");
    }

    /**
     * Puts real ids in place of the tokens in the content: each picture token ("img:…") is
     * uploaded once and becomes its media uuid, and "svc:N" becomes the id of the persona's
     * Nth service.
     *
     * @param  array<array-key, mixed>  $content
     * @return array<array-key, mixed>
     */
    private function withReferences(Website $website, array $content): array
    {
        array_walk_recursive($content, function (mixed &$value) use ($website): void {
            if (! is_string($value)) {
                return;
            }

            if (str_starts_with($value, 'img:')) {
                $token = substr($value, 4);
                $value = $this->media[$token] ??= (string) app(UploadWebsiteImage::class)->handle($website, $this->images->upload($token))->uuid;
            } elseif (str_starts_with($value, 'svc:')) {
                $value = (string) ($this->services[(int) substr($value, 4)] ?? throw new RuntimeException("No demo service [{$value}]."))->id;
            }
        });

        return $content;
    }

    /**
     * The content in one language: every ['ar' => …, 'en' => …] leaf becomes its value in that language.
     *
     * @param  array<array-key, mixed>  $content
     * @return array<array-key, mixed>
     */
    private function inLocale(array $content, string $locale): array
    {
        $result = [];

        foreach ($content as $key => $value) {
            $result[$key] = match (true) {
                $this->isBilingual($value) => $value[$locale] ?? $value['ar'] ?? $value['en'],
                is_array($value) => $this->inLocale($value, $locale),
                default => $value,
            };
        }

        return $result;
    }

    private function isBilingual(mixed $value): bool
    {
        if (! is_array($value) || $value === []) {
            return false;
        }

        $keys = array_keys($value);
        sort($keys);

        return in_array($keys, [['ar', 'en'], ['ar'], ['en']], true) && array_filter($value, static fn (mixed $text): bool => ! is_string($text)) === [];
    }

    /**
     * Thirty days of visits to the website's pages, in each of its languages, busier on weekdays.
     */
    private function visits(Website $website, int $daily): void
    {
        $locales = (array) $website->locales;

        for ($day = 29; $day >= 0; $day--) {
            $date = $this->today->subDays($day);
            $weekend = in_array($date->dayOfWeekIso, [5, 6], true);

            foreach ($locales as $index => $locale) {
                $visits = (int) round(max(2, $daily * ($index === 0 ? 0.75 : 0.25) * ($weekend ? 0.6 : 1.0) * (0.7 + DemoRandom::between(0, 60) / 100)));
                SiteDailyStat::query()->create([
                    'website_id' => $website->id,
                    'date' => $date->toDateString(),
                    'page_key' => 'home',
                    'locale' => $locale,
                    'visits' => $visits,
                    'unique_visitors' => (int) ceil($visits * 0.7),
                ]);
            }
        }
    }

    /**
     * A visitor's request through the CRM intake, on the day it came in, then what the owner did
     * with it: status, notes, tags, follow-up and, for an appointment, the confirmation.
     *
     * @param  array<string, mixed>  $lead
     */
    private function lead(User $owner, Website $website, array $lead): void
    {
        $daysAgo = (int) $lead['days_ago'];
        $form = (string) $lead['form'];
        $locale = (string) ($lead['locale'] ?? $website->default_locale->value);
        $service = isset($lead['service']) ? ($this->services[(int) $lead['service']] ?? null) : null;
        $section = PageSection::query()->where('website_id', $website->id)->where('type', $form)->orderBy('sort_order')->first();
        $settings = AppointmentSettings::fromSettings($website->settings);

        $result = $this->at($daysAgo, fn () => app(Intake::class)->record(new IntakeSubmission(
            workspaceId: $website->workspace_id,
            websiteId: $website->id,
            formType: $form,
            locale: $locale,
            pageId: $section?->page_id,
            sectionId: $section?->id,
            serviceId: $service?->id,
            answers: $this->answers($lead, $locale, $service),
            name: (string) $lead['name'],
            email: isset($lead['email']) ? (string) $lead['email'] : null,
            phone: isset($lead['phone']) ? (string) $lead['phone'] : null,
            message: isset($lead['message']) ? (string) $lead['message'] : null,
            utm: (array) ($lead['utm'] ?? []),
            referrer: isset($lead['referrer']) ? (string) $lead['referrer'] : null,
            ipHash: hash('sha256', '198.51.100.'.DemoRandom::between(1, 250)),
            userAgent: 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36',
            spamVerdict: (string) ($lead['spam'] ?? IntakeSubmission::CLEAN),
            appointment: isset($lead['appointment']) ? new IntakeAppointment(
                preferredDate: $this->today->subDays($daysAgo)->addDays((int) $lead['appointment']['in_days'])->toDateString(),
                timePreference: (string) $lead['appointment']['preference'],
                preferredTime: isset($lead['appointment']['time']) ? (string) $lead['appointment']['time'] : null,
                notes: isset($lead['appointment']['notes']) ? (string) $lead['appointment']['notes'] : null,
                timezone: 'Africa/Cairo',
                sensitive: $settings->sensitive,
            ) : null,
            spamReason: isset($lead['spam_reason']) ? (string) $lead['spam_reason'] : null,
        )));

        $model = $result->leadId !== null ? Lead::query()->find($result->leadId) : null;

        if (! $model instanceof Lead) {
            return;
        }

        $this->afterwards($owner, $model, $lead, $daysAgo);
    }

    /**
     * A lead the owner added by hand, from a call or a meeting.
     *
     * @param  array<string, mixed>  $lead
     */
    private function manualLead(User $owner, array $lead): void
    {
        $daysAgo = (int) $lead['days_ago'];
        $service = isset($lead['service']) ? ($this->services[(int) $lead['service']] ?? null) : null;
        $model = $this->at($daysAgo, fn (): Lead => app(CreateManualLead::class)->handle(
            $owner,
            (string) $lead['name'],
            isset($lead['phone']) ? (string) $lead['phone'] : null,
            isset($lead['email']) ? (string) $lead['email'] : null,
            $service?->id,
            isset($lead['message']) ? (string) $lead['message'] : null,
            LeadStatus::New,
        ));

        $this->afterwards($owner, $model, $lead, $daysAgo);
    }

    /**
     * @param  array<string, mixed>  $lead
     */
    private function afterwards(User $owner, Lead $model, array $lead, int $daysAgo): void
    {
        $handled = max(0, $daysAgo - 1);

        if (isset($lead['appointment']['status'])) {
            $this->appointment($owner, $model, (array) $lead['appointment'], $daysAgo);
        }

        foreach ((array) ($lead['statuses'] ?? (isset($lead['status']) ? [$lead['status']] : [])) as $step => $status) {
            $this->at(max(0, $handled - (int) $step), fn () => app(ChangeLeadStatus::class)->handle(
                $model->refresh(),
                LeadStatus::from((string) $status),
                $owner,
                $status === 'lost' ? (string) ($lead['lost_reason'] ?? '') : null,
                $status === 'won' && isset($lead['value']) ? (int) $lead['value'] * 100 : null,
            ));
        }

        if (isset($lead['review'])) {
            $this->review($model->refresh(), (array) $lead['review']);
        }

        foreach ((array) ($lead['notes'] ?? []) as $note) {
            $this->at($handled, fn () => app(AddNote::class)->handle($model->refresh(), $owner, (string) $note));
        }

        if (isset($lead['tags'])) {
            $ids = array_map(fn (string $name): string => (string) $this->tag($name)->id, (array) $lead['tags']);
            app(SyncTags::class)->handle($model->refresh(), $ids);
        }

        if (isset($lead['follow_up_in'])) {
            app(SetFollowUp::class)->handle($model->refresh(), $this->today->addDays((int) $lead['follow_up_in'])->setTime(10, 0), $owner);
        }
    }

    /**
     * The client's review of a won lead, published by the owner.
     *
     * @param  array<string, mixed>  $input
     */
    private function review(Lead $lead, array $input): void
    {
        $summary = app(LeadReader::class)->summary($lead->id) ?? throw new RuntimeException('The demo lead is gone.');
        app(RequestReview::class)->handle($summary) ?? throw new RuntimeException('The demo lead cannot be asked for a review.');
        $review = Review::query()->where('lead_id', $lead->id)->sole();
        app(SubmitReview::class)->handle($review, (int) $input['rating'], (string) $input['body'], (string) $input['name']);
        app(PublishReview::class)->handle($review->refresh(), true);
    }

    /**
     * Confirms the request for its day and, once that day has passed, marks how it went.
     *
     * @param  array<string, mixed>  $appointment
     */
    private function appointment(User $owner, Lead $lead, array $appointment, int $daysAgo): void
    {
        $model = Appointment::query()->where('lead_id', $lead->id)->first();

        if (! $model instanceof Appointment) {
            return;
        }

        $status = AppointmentStatus::from((string) $appointment['status']);

        if ($status === AppointmentStatus::Requested) {
            return;
        }

        $inDays = (int) $appointment['in_days'];
        [$hour, $minute] = array_map('intval', explode(':', (string) ($appointment['start'] ?? $appointment['time'] ?? '18:00')));
        $start = $this->today->subDays($daysAgo)->addDays($inDays)->setTimezone('Africa/Cairo')->setTime($hour, $minute);

        if ($status === AppointmentStatus::Declined) {
            $this->at(max(0, $daysAgo - 1), fn () => app(ChangeAppointmentStatus::class)->handle($model, $status, $owner));

            return;
        }

        $this->at(max(0, $daysAgo - 1), fn () => app(ConfirmAppointment::class)->handle($model, $start, (int) ($appointment['duration'] ?? 30), ConfirmAppointment::NOTIFY_NONE, $owner));

        if ($status !== AppointmentStatus::Confirmed) {
            $this->at(max(0, $daysAgo - $inDays), fn () => app(ChangeAppointmentStatus::class)->handle($model->refresh(), $status, $owner));
        }
    }

    /**
     * What the visitor typed, labelled in their language the way the public form labels it.
     *
     * @param  array<string, mixed>  $lead
     * @return list<array{key: string, label: string, value: string, type: string}>
     */
    private function answers(array $lead, string $locale, ?Service $service): array
    {
        $answers = [];
        $add = static function (string $key, string $value, string $type) use (&$answers, $locale): void {
            $answers[] = ['key' => $key, 'label' => (string) __("forms.fields.{$key}", [], $locale), 'value' => $value, 'type' => $type];
        };

        if ($service !== null) {
            $add($lead['form'] === 'consultation' ? 'topic' : 'service', (string) $service->getTranslation('name', $locale), 'select');
        }

        foreach (['name' => 'text', 'phone' => 'phone', 'email' => 'email', 'company' => 'text'] as $key => $type) {
            if (isset($lead[$key])) {
                $add($key, (string) $lead[$key], $type);
            }
        }

        foreach (['timeline', 'preferred_contact', 'time_window'] as $key) {
            if (isset($lead[$key])) {
                $add($key, (string) __("forms.options.{$key}.{$lead[$key]}", [], $locale), 'select');
            }
        }

        if (isset($lead['budget'])) {
            $add('budget', (string) $lead['budget'], 'select');
        }

        $day = static fn (int $inDays): string => CarbonImmutable::now()->addDays($inDays)->toDateString();

        if (isset($lead['preferred_day'])) {
            $add('preferred_day', $day((int) $lead['preferred_day']), 'date');
        }

        if (isset($lead['appointment'])) {
            $add('appointment_day', $day((int) $lead['appointment']['in_days']), 'date');
            $add('time_preference', (string) __('forms.options.time_preference.'.$lead['appointment']['preference'], [], $locale), 'select');
        }

        if (isset($lead['message'])) {
            $add(match ($lead['form']) {
                'service_request' => 'details',
                'consultation' => 'description',
                'callback' => 'note',
                'appointment' => 'notes',
                default => 'message',
            }, (string) $lead['message'], 'textarea');
        }

        foreach ((array) ($lead['questions'] ?? []) as $label => $value) {
            $answers[] = ['key' => 'q_'.substr(hash('sha256', (string) $label), 0, 10), 'label' => (string) $label, 'value' => (string) $value, 'type' => 'short_text'];
        }

        return $answers;
    }

    private function tag(string $name): Tag
    {
        $colors = Tag::COLORS;

        return $this->tags[$name] ??= Tag::query()->where('name', $name)->first()
            ?? app(SaveTag::class)->handle($name, $colors[count($this->tags) % count($colors)]);
    }

    /**
     * @param  array<string, mixed>  $persona
     * @return list<array<string, mixed>>
     */
    private function listOf(array $persona, string $key): array
    {
        return array_values(array_filter((array) ($persona[$key] ?? []), 'is_array'));
    }

    /**
     * Runs the callback as if it were that many days ago, at a working hour of that day.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function at(int $daysAgo, Closure $callback): mixed
    {
        $moment = $this->today->subDays($daysAgo)->setTime(9 + DemoRandom::between(0, 9), DemoRandom::between(0, 59));
        $moment = $moment->greaterThan($this->today) ? $this->today->subMinutes(DemoRandom::between(5, 90)) : $moment;
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);

        try {
            return $callback();
        } finally {
            Carbon::setTestNow($this->today);
            CarbonImmutable::setTestNow($this->today);
        }
    }
}
