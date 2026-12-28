<?php

declare(strict_types=1);

namespace App\Modules\Sites\Exceptions;

use App\Modules\Sites\DTOs\PublishReport;
use RuntimeException;

/**
 * The pre-publish checks found blocking problems, or platform staff suspended the website.
 * Nothing was published.
 */
final class WebsiteNotPublishable extends RuntimeException
{
    private function __construct(string $message, public readonly ?PublishReport $report = null)
    {
        parent::__construct($message);
    }

    public static function because(PublishReport $report): self
    {
        return new self('The website has problems that block publishing.', $report);
    }

    public static function suspended(): self
    {
        return new self('The website is suspended by platform staff.');
    }
}
