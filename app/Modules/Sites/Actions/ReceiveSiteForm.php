<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeFile;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\DTOs\Forms\FormOutcome;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\DTOs\Forms\VisitorField;
use App\Modules\Sites\DTOs\VisitSource;
use App\Modules\Sites\Enums\AfterSubmit;
use App\Modules\Sites\Enums\FormFieldType;
use App\Modules\Sites\Enums\FormOutcomeStatus;
use App\Modules\Sites\Enums\FormTokenCheck;
use App\Modules\Sites\Enums\TurnstileVerdict;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Sections\AppointmentSection;
use App\Modules\Sites\Services\AppointmentRequests;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\SiteSeo;
use App\Modules\Sites\Services\Turnstile;
use App\Modules\Sites\Services\WhatsAppSummary;
use App\Support\Media\UploadName;
use App\Support\Phone\PhoneNumber;
use App\Support\Privacy\IpHash;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

/**
 * A visitor sends a form of a published website (P1-11, plan §6.2).
 *
 * The form's schema is read from the published snapshot by section_id, never from the
 * request, and only its inputs are validated and kept, so a forged input is ignored and an
 * input the owner hid is never asked for. In order:
 *
 * A question with a condition the answers do not meet is left out in the same way (S26).
 *
 * 1. The language must be one of the website's, and the signed token (FormTokens) valid for
 *    this website and section and not expired; else the visitor is asked to send again.
 * 2. A filled honeypot, or a form sent sooner than a person could fill it, is kept as spam
 *    (no contact, no lead) with its reason, and answered like any other submit, so bots
 *    learn nothing. The owner's spam folder lists the fast ones, which may be people; the
 *    honeypot catches bots, so those stay out of it (P3-08).
 * 3. The schema's rules, with the labels in the visitor's language.
 * 4. Cloudflare Turnstile, when it is configured. A failed challenge is refused; when
 *    Cloudflare cannot be reached the submission is kept as suspect (still a lead).
 * 5. Crm\Contracts\Intake::record stores the submission first, then the contact and lead
 *    (Principle 9). Lead capture is never limited by plan.
 *
 * An appointment request (P3-16) is refused while the website's appointments are off, and
 * after the schema's rules AppointmentRequests checks the phone and refuses a day the owner
 * is closed; the lead then carries what was asked (IntakeAppointment).
 *
 * Files (S27) are taken only by the schema's file questions. Everything kept as text (the
 * answers, the old input) holds their names; the files themselves go to the CRM apart.
 *
 * The website must be live; the caller has checked it.
 */
final class ReceiveSiteForm
{
    /** @var list<string> */
    private const array UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    /** @var array<string, string> */
    private const array DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', '٬' => ',',
    ];

    public function __construct(
        private readonly FormTokens $tokens,
        private readonly Turnstile $turnstile,
        private readonly Intake $intake,
        private readonly ProfileReader $profiles,
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly SiteSeo $seo,
        private readonly AppointmentRequests $appointments,
        private readonly ServiceCatalog $catalog,
    ) {}

    /**
     * The outcome, or null when the published website has no form with this section id.
     *
     * @param  array<string, mixed>  $snapshot  the website's published snapshot
     */
    public function handle(Website $website, array $snapshot, Request $request): ?FormOutcome
    {
        $schema = $this->schema($snapshot, $request->input(FormSchema::SECTION_INPUT));

        if ($schema === null) {
            return null;
        }

        $input = $this->withFileLists($schema, $this->withWesternDigits($schema, $request->all()));
        $schema = $schema->asked($input);
        $locales = $this->seo->locales($snapshot);
        $requested = Locale::tryFrom((string) (is_string($request->input(FormSchema::LOCALE_INPUT)) ? $request->input(FormSchema::LOCALE_INPUT) : ''));
        $locale = in_array($requested, $locales, true) ? $requested : $locales[0];
        $placement = $this->placement($snapshot, $schema->sectionId);
        $addonIds = $this->addonIds($request);
        $old = [...$this->answersIn($schema, $input), FormSchema::ADDONS_INPUT => $addonIds];

        app()->setLocale($locale->value);

        $token = $this->tokens->check($request->input(FormSchema::TOKEN_INPUT), $website->id, $schema->sectionId);

        if ($requested !== $locale || $token === FormTokenCheck::Invalid || $token === FormTokenCheck::Expired) {
            return $this->refused($website, $schema, $locale, $placement['anchor'], [FormSchema::FORM_ERROR => [(string) __('forms.errors.expired')]], $old);
        }

        $isAppointment = $schema->formType === AppointmentSection::KEY;

        if ($isAppointment && ! $this->appointments->accepting($website, $snapshot)) {
            return $this->refused($website, $schema, $locale, $placement['anchor'], [FormSchema::FORM_ERROR => [(string) __('forms.errors.appointments_off')]], $old);
        }

        $spamReason = match (true) {
            filled($request->input(FormSchema::HONEYPOT_INPUT)) => IntakeSubmission::REASON_HONEYPOT,
            $token === FormTokenCheck::TooFast => IntakeSubmission::REASON_TOO_FAST,
            default => null,
        };
        $verdict = $spamReason !== null ? IntakeSubmission::SPAM : IntakeSubmission::CLEAN;

        if ($verdict !== IntakeSubmission::SPAM) {
            $validator = Validator::make($input, $schema->rules(), $schema->messages($locale), $schema->attributes($locale));

            if ($validator->fails()) {
                /** @var array<string, list<string>> $errors */
                $errors = $this->withFileErrors($schema, $validator->errors()->toArray());

                return $this->refused($website, $schema, $locale, $placement['anchor'], $errors, $old);
            }

            $problems = $isAppointment ? $this->appointments->problems($website, $validator->validated(), $locale) : [];

            if ($problems !== []) {
                return $this->refused($website, $schema, $locale, $placement['anchor'], $problems, $old);
            }

            $turnstile = $this->turnstile->verify($request->input(Turnstile::RESPONSE_INPUT), $request->ip());

            if ($turnstile === TurnstileVerdict::Failed) {
                return $this->refused($website, $schema, $locale, $placement['anchor'], [FormSchema::FORM_ERROR => [(string) __('forms.errors.challenge')]], $old);
            }

            $verdict = $turnstile === TurnstileVerdict::Unavailable ? IntakeSubmission::SUSPECT : IntakeSubmission::CLEAN;
            $old = [...array_intersect_key($validator->validated(), $schema->rules()), ...$this->fileNames($schema, $input)];
        }

        $answers = $this->withAddons($schema->answers($old, $locale), $website, $old[VisitorField::SERVICE] ?? null, $addonIds, $locale);

        try {
            $this->intake->record($this->submission($website, $schema, $locale, $placement['page'], $old, $answers, $request, $verdict, $spamReason, $this->files($schema, $input)));
        } catch (Throwable $exception) {
            report($exception);

            return new FormOutcome(
                FormOutcomeStatus::Failed,
                $locale,
                $schema->sectionId,
                $placement['anchor'],
                (string) __('forms.errors.failed'),
                [FormSchema::FORM_ERROR => [(string) __('forms.errors.failed')]],
                token: $this->tokens->issueReady($website->id, $schema->sectionId),
                old: $old,
            );
        }

        return new FormOutcome(
            FormOutcomeStatus::Sent,
            $locale,
            $schema->sectionId,
            $placement['anchor'],
            $schema->successMessage($locale),
            whatsapp: $schema->afterSubmit === AfterSubmit::WhatsApp
                ? WhatsAppSummary::link($this->ownerPhone($website, $snapshot, $locale), WhatsAppSummary::message($schema, $answers, $locale))
                : null,
        );
    }

    /**
     * The published schema of the section, or null.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function schema(array $snapshot, mixed $sectionId): ?FormSchema
    {
        $schemas = is_array($snapshot['form_schemas'] ?? null) ? $snapshot['form_schemas'] : [];
        $data = is_string($sectionId) && $sectionId !== '' ? ($schemas[$sectionId] ?? null) : null;

        if (! is_array($data)) {
            return null;
        }

        try {
            $schema = FormSchema::fromArray($data);
        } catch (InvalidArgumentException) {
            return null;
        }

        return $schema->sectionId === $sectionId ? $schema : null;
    }

    /**
     * The page that holds the section, and the section's anchor there: its type for the
     * first visible section of that type, else type-2, type-3… (SectionRenderer).
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{page: string|null, anchor: string}
     */
    private function placement(array $snapshot, string $sectionId): array
    {
        foreach (is_array($snapshot['pages'] ?? null) ? $snapshot['pages'] : [] as $page) {
            $counts = [];

            foreach (is_array($page['sections'] ?? null) ? $page['sections'] : [] as $section) {
                $type = is_string($section['type'] ?? null) ? $section['type'] : '';
                $counts[$type] = ($counts[$type] ?? 0) + 1;

                if (($section['id'] ?? null) === $sectionId) {
                    return [
                        'page' => is_string($page['id'] ?? null) ? $page['id'] : null,
                        'anchor' => $counts[$type] === 1 ? $type : $type.'-'.$counts[$type],
                    ];
                }
            }
        }

        return ['page' => null, 'anchor' => ''];
    }

    /**
     * The visitor's text answers to the schema's inputs, as sent: to fill the form in again,
     * or to keep a spam submission without validating it.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<string, string|list<string>>
     */
    private function answersIn(FormSchema $schema, array $input): array
    {
        $answers = [];

        foreach ($schema->inputs() as $field) {
            $value = $input[$field->key] ?? null;

            if (is_scalar($value)) {
                $answers[$field->key] = mb_substr((string) $value, 0, 5000);
            } elseif (is_array($value) && $field->type === FormFieldType::MultiChoice) {
                $answers[$field->key] = array_values(array_filter($value, static fn (mixed $chosen): bool => is_string($chosen) && $field->option($chosen) !== null));
            }
        }

        return [...$answers, ...$this->fileNames($schema, $input)];
    }

    /**
     * The input with each file question as the list of its uploaded files, null without any,
     * whatever else was sent under its name.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    private function withFileLists(FormSchema $schema, array $input): array
    {
        foreach ($schema->fileInputs() as $field) {
            $value = $input[$field->key] ?? null;
            $files = array_values(array_filter(is_array($value) ? $value : [$value], static fn (mixed $file): bool => $file instanceof UploadedFile));
            $input[$field->key] = $files === [] ? null : $files;
        }

        return $input;
    }

    /**
     * The files of the questions that were asked, under their cleaned names.
     *
     * @param  array<array-key, mixed>  $input  after withFileLists()
     * @return list<IntakeFile>
     */
    private function files(FormSchema $schema, array $input): array
    {
        $files = [];

        foreach ($schema->fileInputs() as $field) {
            foreach ($input[$field->key] ?? [] as $file) {
                $files[] = new IntakeFile($field->key, UploadName::clean($file->getClientOriginalName()), $file);
            }
        }

        return $files;
    }

    /**
     * @param  array<array-key, mixed>  $input  after withFileLists()
     * @return array<string, list<string>>
     */
    private function fileNames(FormSchema $schema, array $input): array
    {
        $names = [];

        foreach (array_slice($this->files($schema, $input), 0, 100) as $file) {
            $names[$file->field][] = $file->name;
        }

        return $names;
    }

    /**
     * The errors with those of single files ("q_x.0") under their question, once each.
     *
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function withFileErrors(FormSchema $schema, array $errors): array
    {
        foreach ($schema->fileInputs() as $field) {
            foreach ($errors as $key => $messages) {
                if (str_starts_with($key, $field->key.'.')) {
                    unset($errors[$key]);
                    $errors[$field->key] = array_values(array_unique([...($errors[$field->key] ?? []), ...$messages]));
                }
            }
        }

        return $errors;
    }

    /**
     * The input with the numbers in Western digits, as "5,000" or "٥٠٠٠" may be typed.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    private function withWesternDigits(FormSchema $schema, array $input): array
    {
        foreach ($schema->questions as $field) {
            $value = $input[$field->key] ?? null;

            if ($field->type === FormFieldType::Number && is_string($value)) {
                $value = strtr($value, self::DIGITS);
                $input[$field->key] = trim((string) preg_replace('/,(?=\d{3}(?:\D|$))/', '', $value));
            }
        }

        return $input;
    }

    /**
     * The ids of the add-ons the visitor ticked, as sent; the catalog keeps only those of
     * the chosen service.
     *
     * @return list<string>
     */
    private function addonIds(Request $request): array
    {
        $ids = $request->input(FormSchema::ADDONS_INPUT);

        return is_array($ids) ? array_slice(array_values(array_filter($ids, static fn (mixed $id): bool => is_string($id) && strlen($id) <= 26)), 0, 50) : [];
    }

    /**
     * The answers with the names of the chosen add-ons after the service.
     *
     * @param  list<array{key: string, label: string, value: string, type: string}>  $answers
     * @param  list<string>  $addonIds
     * @return list<array{key: string, label: string, value: string, type: string}>
     */
    private function withAddons(array $answers, Website $website, mixed $service, array $addonIds, Locale $locale): array
    {
        $position = array_search(VisitorField::SERVICE, array_column($answers, 'key'), true);
        $workspace = $this->workspaces->find($website->workspace_id);

        if ($addonIds === [] || $position === false || ! is_string($service) || $workspace === null) {
            return $answers;
        }

        $addons = $this->current->runAs($workspace, fn (): array => $this->catalog->requested($locale, $service, $addonIds)->addons ?? []);

        if ($addons !== []) {
            array_splice($answers, $position + 1, 0, [[
                'key' => FormSchema::ADDONS_INPUT,
                'label' => (string) __('forms.addons', [], $locale->value),
                'value' => implode(__('crm.list_separator', [], $locale->value), array_column($addons, 'name')),
                'type' => 'text',
            ]]);
        }

        return $answers;
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, mixed>  $old
     */
    private function refused(Website $website, FormSchema $schema, Locale $locale, string $anchor, array $errors, array $old): FormOutcome
    {
        return new FormOutcome(
            FormOutcomeStatus::Invalid,
            $locale,
            $schema->sectionId,
            $anchor,
            (string) (array_values($errors)[0][0] ?? __('forms.errors.expired')),
            $errors,
            token: $this->tokens->issueReady($website->id, $schema->sectionId),
            old: $old,
        );
    }

    /**
     * @param  array<string, mixed>  $values  the inputs to keep
     * @param  list<array{key: string, label: string, value: string, type: string}>  $answers
     * @param  string  $verdict  IntakeSubmission::CLEAN, SPAM or SUSPECT
     * @param  string|null  $spamReason  IntakeSubmission::REASON_HONEYPOT or REASON_TOO_FAST
     * @param  list<IntakeFile>  $files
     */
    private function submission(Website $website, FormSchema $schema, Locale $locale, ?string $pageId, array $values, array $answers, Request $request, string $verdict, ?string $spamReason, array $files): IntakeSubmission
    {
        $text = static function (string $key) use ($values): ?string {
            $value = $values[$key] ?? null;

            return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
        };
        $service = $text(VisitorField::SERVICE);
        $referrer = $request->input('referrer');

        return new IntakeSubmission(
            workspaceId: $website->workspace_id,
            websiteId: $website->id,
            formType: $schema->formType,
            locale: $locale->value,
            pageId: $pageId,
            sectionId: $schema->sectionId,
            serviceId: $service !== null && $schema->input(VisitorField::SERVICE)?->option($service) !== null ? $service : null,
            answers: $answers,
            name: $text(VisitorField::NAME),
            email: $text(VisitorField::EMAIL),
            phone: $text(VisitorField::PHONE),
            message: $text(VisitorField::MESSAGE),
            utm: $this->utm($request),
            referrer: is_string($referrer) && $referrer !== '' ? $referrer : $request->headers->get('referer'),
            ipHash: IpHash::of($request->ip()),
            userAgent: $request->userAgent(),
            spamVerdict: $verdict,
            appointment: $schema->formType === AppointmentSection::KEY && $verdict !== IntakeSubmission::SPAM ? $this->appointments->details($website, $values) : null,
            spamReason: $spamReason,
            source: $this->source($request),
            serviceAddons: $this->addonIds($request),
            files: $files,
        );
    }

    /**
     * Where the visitor came from, from the marker the page posted, else the one in the
     * address of the page the form was sent from; null when neither has one.
     */
    private function source(Request $request): ?string
    {
        parse_str((string) parse_url((string) $request->headers->get('referer'), PHP_URL_QUERY), $fromPage);

        return VisitSource::leadSource($request->input(VisitSource::INPUT, $fromPage[VisitSource::INPUT] ?? null));
    }

    /**
     * The UTM parameters the page posted (the script reads them from its address), else
     * those of the page the form was sent from (the Referer, without JavaScript).
     *
     * @return array<string, string>
     */
    private function utm(Request $request): array
    {
        parse_str((string) parse_url((string) $request->headers->get('referer'), PHP_URL_QUERY), $fromPage);
        $utm = [];

        foreach (self::UTM_KEYS as $key) {
            $value = $request->input($key, $fromPage[$key] ?? null);

            if (is_string($value) && trim($value) !== '') {
                $utm[$key] = trim($value);
            }
        }

        return $utm;
    }

    /**
     * The owner's WhatsApp number: the one on the page's WhatsApp section, else the public
     * phone of the profile, in E.164.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function ownerPhone(Website $website, array $snapshot, Locale $locale): ?string
    {
        foreach (is_array($snapshot['pages'] ?? null) ? $snapshot['pages'] : [] as $page) {
            foreach (is_array($page['sections'] ?? null) ? $page['sections'] : [] as $section) {
                $content = is_array($section['content'] ?? null) ? $section['content'] : [];
                $phone = ($section['type'] ?? null) === 'whatsapp' ? ($content[$locale->value]['phone'] ?? null) : null;

                if (is_string($phone) && $phone !== '') {
                    return $phone;
                }
            }
        }

        $workspace = $this->workspaces->find($website->workspace_id);
        $profile = $workspace === null ? null : $this->current->runAs($workspace, fn () => $this->profiles->current($locale));

        return PhoneNumber::toE164($profile?->publicPhone, (string) config('crm.phone_region', 'EG'));
    }
}
