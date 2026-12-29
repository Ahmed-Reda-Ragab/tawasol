<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Contracts;

/**
 * Records internal product analytics (plan §16, P1-19) in product_events.
 *
 *     app(ProductEvents::class)->record(ProductEvents::TELEGRAM_CONNECTED, ['channel' => 'telegram']);
 *
 * Never throws: a failure is logged and swallowed, so analytics can never break the
 * action that reports it. Properties are for counting and grouping only: flat keys in
 * snake_case with scalar values (ids, keys, numbers, flags). Anything that may be
 * personal data (an email, a phone number, a name, an IP, free text) is dropped.
 */
interface ProductEvents
{
    public const string SIGNED_UP = 'signed_up';

    public const string WEBSITE_CREATED = 'website_created';

    public const string WEBSITE_PUBLISHED = 'website_published';

    public const string LEAD_RECEIVED = 'lead_received';

    public const string LEAD_STATUS_CHANGED = 'lead_status_changed';

    public const string EDITOR_OPENED = 'editor_opened';

    /**
     * Recorded by the Telegram channel when an owner connects it.
     */
    public const string TELEGRAM_CONNECTED = 'telegram_connected';

    /**
     * Recorded by the share kit when an owner copies or downloads something from it.
     */
    public const string SHARE_KIT_USED = 'share_kit_used';

    /**
     * Recorded by the onboarding wizard (P2-12) when a workspace first opens it.
     */
    public const string ONBOARDING_STARTED = 'onboarding_started';

    /**
     * Recorded by the onboarding wizard for each step the owner completes, with the step key.
     */
    public const string ONBOARDING_STEP_COMPLETED = 'onboarding_step_completed';

    /**
     * Recorded by the onboarding wizard when the owner leaves it for the dashboard, with the step.
     */
    public const string ONBOARDING_SKIPPED = 'onboarding_skipped';

    /**
     * Recorded by the onboarding wizard when the owner finishes it, after publishing.
     */
    public const string ONBOARDING_COMPLETED = 'onboarding_completed';

    /**
     * Recorded by the website page when an owner switches a website's languages (P2-09).
     */
    public const string WEBSITE_LANGUAGES_CHANGED = 'website_languages_changed';

    /**
     * Recorded by the home page when a visitor arrives from a link Tawasol placed, such as the
     * "Made with Tawasol" badge (P4-09): the source, the referring website's address, the language.
     */
    public const string REFERRAL_VISIT = 'referral_visit';

    /**
     * Records that something happened now.
     *
     * @param  string  $name  one of the constants above (snake_case, at most 60 characters)
     * @param  array<string, mixed>  $properties  scalar values only; personal data is dropped
     * @param  string|null  $workspaceId  null for the current workspace, if there is one
     * @param  int|null  $userId  null for the signed-in user, if there is one
     */
    public function record(string $name, array $properties = [], ?string $workspaceId = null, ?int $userId = null): void;

    /**
     * Whether the current workspace ever recorded one of these events; false without a
     * current workspace. The dashboard's checklist asks it whether the owner shared their
     * website (SHARE_KIT_USED, ONBOARDING_COMPLETED).
     *
     * @param  list<string>  $names  constants above
     */
    public function hasRecorded(array $names): bool;
}
