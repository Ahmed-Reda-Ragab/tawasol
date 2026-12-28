<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * The result of the pre-publish checks: blocking problems first, then warnings.
 */
final readonly class PublishReport
{
    /**
     * @param  list<PublishProblem>  $problems
     */
    public function __construct(public array $problems) {}

    /**
     * Nothing blocks the publish (warnings may remain).
     */
    public function passes(): bool
    {
        return $this->blocking() === [];
    }

    /**
     * @return list<PublishProblem>
     */
    public function blocking(): array
    {
        return array_values(array_filter($this->problems, static fn (PublishProblem $problem): bool => $problem->blocking));
    }

    /**
     * @return list<PublishProblem>
     */
    public function warnings(): array
    {
        return array_values(array_filter($this->problems, static fn (PublishProblem $problem): bool => ! $problem->blocking));
    }

    /**
     * @return list<string>
     */
    public function codes(): array
    {
        return array_map(static fn (PublishProblem $problem): string => $problem->code, $this->problems);
    }
}
