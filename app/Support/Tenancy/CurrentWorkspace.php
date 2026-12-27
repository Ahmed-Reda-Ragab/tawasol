<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Exceptions\Tenancy\MissingWorkspaceContext;
use Closure;
use Illuminate\Support\Facades\Context;

/**
 * The workspace the current request, job or command acts in (plan §12.5).
 *
 * Set by SetCurrentWorkspace in the dashboard, by RestoreWorkspaceFromContext in
 * queued jobs, and by runAs() in console and admin code. Registered as a scoped
 * instance, so it never leaks from one request or job into the next.
 *
 * The id is also put in Laravel's Context (hidden), which carries it into any
 * job dispatched while it is set.
 */
final class CurrentWorkspace
{
    public const string CONTEXT_KEY = 'workspace_id';

    private ?WorkspaceContext $workspace = null;

    public function set(WorkspaceContext $workspace): void
    {
        $this->workspace = $workspace;

        Context::addHidden(self::CONTEXT_KEY, $workspace->id);
    }

    public function forget(): void
    {
        $this->workspace = null;

        Context::forgetHidden(self::CONTEXT_KEY);
    }

    public function get(): ?WorkspaceContext
    {
        return $this->workspace;
    }

    public function has(): bool
    {
        return $this->workspace !== null;
    }

    /**
     * @throws MissingWorkspaceContext
     */
    public function require(): WorkspaceContext
    {
        return $this->workspace ?? throw MissingWorkspaceContext::create();
    }

    /**
     * @throws MissingWorkspaceContext
     */
    public function id(): string
    {
        return $this->require()->id;
    }

    /**
     * Runs the callback inside the given workspace, then restores whatever was current before.
     *
     * @template TResult
     *
     * @param  Closure(WorkspaceContext): TResult  $callback
     * @return TResult
     */
    public function runAs(WorkspaceContext $workspace, Closure $callback): mixed
    {
        $previous = $this->workspace;
        $this->set($workspace);

        try {
            return $callback($workspace);
        } finally {
            $previous !== null ? $this->set($previous) : $this->forget();
        }
    }
}
