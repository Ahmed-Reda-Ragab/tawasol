<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * One finding of the pre-publish checks (plan §5.8), in the dashboard language.
 * A blocking problem stops the publish; a warning is only shown.
 *
 * Codes: slug, email_unverified, no_sections, no_heading, incomplete_section,
 * missing_translation (blocking); unknown_section, broken_link, no_contact,
 * provisional_address (warnings).
 */
final readonly class PublishProblem
{
    public function __construct(
        public string $code,
        public string $message,
        public bool $blocking,
        public ?string $sectionId = null,
    ) {}
}
