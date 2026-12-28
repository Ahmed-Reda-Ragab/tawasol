<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Crm\Contracts\Intake;
use App\Modules\Crm\DTOs\IntakeResult;
use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Sites\Models\Website;

/**
 * Builds the submissions the public form endpoint hands to the CRM intake.
 */
final class IntakeSubmissions
{
    /**
     * A clean Arabic contact-form submission through the website; any constructor argument can be overridden by name.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function for(Website $website, array $overrides = []): IntakeSubmission
    {
        return new IntakeSubmission(...[
            'workspaceId' => $website->workspace_id,
            'websiteId' => $website->id,
            'formType' => 'contact',
            'locale' => 'ar',
            'pageId' => null,
            'sectionId' => null,
            'serviceId' => null,
            'answers' => [
                ['key' => 'name', 'label' => 'الاسم', 'value' => 'سارة أحمد', 'type' => 'text'],
                ['key' => 'email', 'label' => 'البريد الإلكتروني', 'value' => 'sara@example.com', 'type' => 'email'],
                ['key' => 'phone', 'label' => 'رقم الهاتف', 'value' => '01012345678', 'type' => 'phone'],
                ['key' => 'message', 'label' => 'رسالتك', 'value' => 'أرغب في حجز استشارة.', 'type' => 'textarea'],
            ],
            'name' => 'سارة أحمد',
            'email' => 'sara@example.com',
            'phone' => '01012345678',
            'message' => 'أرغب في حجز استشارة.',
            'utm' => [],
            'referrer' => null,
            'ipHash' => hash('sha256', '203.0.113.7'),
            'userAgent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)',
            'spamVerdict' => 'clean',
            ...$overrides,
        ]);
    }

    /**
     * Records such a submission through the Intake contract.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function record(Website $website, array $overrides = []): IntakeResult
    {
        return app(Intake::class)->record(self::for($website, $overrides));
    }
}
