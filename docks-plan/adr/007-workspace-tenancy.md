# ADR-007: One database, `workspace_id` on every owned row, enforced by a model trait

- **Status:** Accepted
- **Date:** 2026-12-27
- **Plan ref:** §12.5, roadmap P0-10 and P0-11

## Context

Every customer works inside a workspace, and a leak of one workspace's leads or contacts to another is the worst failure the product can have. The data is small per workspace, there is one developer, and the stack is a plain Laravel monolith on SQLite locally and MySQL in production (ADR-003). Dashboard requests, queued jobs, console commands, and later the public sites and the admin area all touch workspace data. Each one needs to know which workspace it is acting in.

## Decision

**Storage.** One database. Every workspace-owned table has a `workspace_id` column, indexed, with a foreign key to `workspaces` (ULID). There is no database or schema per tenant.

**The current workspace.** `App\Support\Tenancy\CurrentWorkspace` is a scoped service holding a `WorkspaceContext` DTO (id, name, default locale, timezone, country, currency). Code outside the Workspace module reads it and never touches the `Workspace` model. It is set in four places:

| Where | How |
|---|---|
| Dashboard requests | `SetCurrentWorkspace` middleware (alias `workspace`), after `auth` and before route model binding. It opens only a workspace the user is a member of, and saves the fallback choice to `users.current_workspace_id`. |
| Queued jobs | `CurrentWorkspace::set()` also writes the id to hidden `Context`. Laravel copies it into every job payload. `RestoreWorkspaceFromContext`, listening on `Context::hydrated`, reopens that workspace before the job runs. No job opts in. |
| Console, admin, tests | `CurrentWorkspace::runAs($context, fn () => …)`, which restores the previous workspace afterwards, even on an exception. |
| Public sites (Phase 1) | host → website → workspace, in the public-site middleware. Not built yet. |

`App\Support` reaches the workspaces table only through the `WorkspaceResolver` interface, which the Workspace module implements, so the shared kernel never depends on a module (ADR-006).

**The boundary: `BelongsToWorkspace`.** Every model whose table has `workspace_id` uses the trait:

- A global scope adds `where workspace_id = current` to every query. **With no current workspace, the query throws `MissingWorkspaceContext`** instead of returning everything.
- On create it fills `workspace_id` from the current workspace. A different value throws `WorkspaceMismatch`, and so does changing `workspace_id` on an existing record.
- Route model binding goes through the scoped query, so another workspace's id is a 404.
- `Model::withoutWorkspaceScope()` is the only way to read across workspaces, for platform admin and system code. From P1-20 every admin use is written to the audit log.

Controllers never filter by `workspace_id` by hand and never accept it from a request.

**The second lock: policies.** Each workspace-owned model has a policy extending `WorkspaceRecordPolicy`. `inCurrentWorkspace($record)` allows a record of the current workspace. Anything else is denied as **not found** (404, never 403), so a record's existence is not revealed. This catches records loaded without the scope (jobs, admin, `withoutWorkspaceScope`). Roles come with team members in Phase 3; until then every member may act on their workspace's data.

**Exemption.** `WorkspaceMember` holds `workspace_id` but is unscoped on purpose: memberships are read before any workspace is current, to decide which one the user may enter. Any further exemption is added to `UNSCOPED_ON_PURPOSE` in `tests/Feature/Support/Tenancy/WorkspaceOwnedModelsTest.php` with a reason, and reviewed in the PR.

**Proof, enforced by tests:**

- `WorkspaceOwnedModelsTest` scans `app/Models` and `app/Modules/*/Models` and fails if a model with a `workspace_id` column lacks the trait and is not exempted.
- Every workspace-owned resource gets one isolation test with the kit in `tests/Support/WorkspaceIsolation.php`, called through `workspaceIsolation()`. The owner must reach the record through its routes (so a route that 404s for everyone cannot pass), and another workspace's owner must not see it in the list, must get 403 or 404 on view, update and delete, and must leave it unchanged.

## Consequences

- A forgotten `where` cannot leak data: the scope is on the model, and a missing context fails loudly in tests instead of silently returning every workspace's rows.
- Code that runs outside a request (scheduled commands, seeders, data fixes) must wrap its work in `runAs()` or use `withoutWorkspaceScope()` deliberately. That friction is intended.
- Cross-workspace reports (admin, billing) query through `withoutWorkspaceScope()` or the Workspace module's `WorkspaceDirectory` contract, never by turning the scope off globally.
- Raw `DB::table()` queries bypass the scope. They are not used on workspace-owned tables; a reviewer rejects them.
- Usage limits are counted per workspace: the module that owns the data registers a meter with `Entitlements::meterUsing('websites.max', fn (WorkspaceContext $w): int => …)`, and the count runs inside the scope.
- Moving one large customer to its own database later means exporting rows by `workspace_id`. The ULID keys make that possible without renumbering.

## Alternatives considered

- **Database or schema per tenant (e.g. stancl/tenancy):** strongest isolation, but a new dependency, a migration run per tenant, and harder cross-workspace admin and billing queries. The data volume does not justify it. Revisit if a customer contractually needs its own database.
- **Manual `where('workspace_id', …)` in every query:** no magic, but one forgotten clause is a data leak, and nothing catches it.
- **Job middleware to restore the workspace (the plan's first draft):** every job would have to opt in, and forgetting it means a job runs with no workspace. The `Context::hydrated` hook covers every job automatically.
