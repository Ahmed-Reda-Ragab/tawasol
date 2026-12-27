# ADR-006: Domain modules under app/Modules; views, lang and tests in standard locations

- **Status:** Accepted
- **Date:** 2026-12-27
- **Plan ref:** §12.2–§12.4

## Context

The product has about a dozen domains (Workspace, Sites, Crm, Notifications…). A flat `app/` folder mixes them and lets any class reach into any table. Fully self-contained modules (own routes, views and migrations per module) fight Laravel's `make:*` commands, Boost and IDE tooling, which all expect the standard locations.

## Decision

**PHP domain code is grouped by module:**

```text
app/Modules/{Module}/
  Contracts/   DTOs/   Events/        # PUBLIC: other modules may use these
  Actions/  Enums/  Http/Controllers/  Http/Requests/
  Jobs/  Listeners/  Models/  Policies/  Services/
  Providers/{Module}ServiceProvider.php
app/Support/                          # shared kernel: tenancy, localization, shared value objects
```

- A module may use another module's `Contracts`, `DTOs` and `Events` only. Everything else is private to its module.
- `App\Support` never depends on `App\Modules`.
- Each module has one service provider, `Providers/{Module}ServiceProvider`, extending Laravel's `ServiceProvider` and listed in `bootstrap/providers.php`. It binds the module's `Contracts` to their implementations. A test fails when a module's provider is missing from that list.
- Laravel discovers module policies by convention (`Modules\X\Models\Lead` → `Modules\X\Policies\LeadPolicy`), and `bootstrap/app.php` adds `app/Modules/*/Listeners` to event discovery, so neither needs manual registration.
- These rules are enforced by Pest architecture tests in `tests/Arch/ModulesTest.php`.
- Non-module code keeps Laravel's conventions (`App\Http\Middleware`, `App\Enums`, `App\Providers`), checked by Pest's `laravel` preset.

**Everything else stays in Laravel's standard locations, grouped by module or area:**

```text
database/migrations/                  # filenames say what they create; no per-module folders
resources/views/
  layouts/        app · guest · admin · preview    # used as <x-layouts::app>
  partials/       app/ (sidebar, topbar) · admin/ · flash · breadcrumbs · head
  components/ui/  button · input · select · textarea · card · badge · table · modal · tabs …   # <x-ui.button>
  components/form/  locale-tabs · locale-panel …                                                # <x-form.locale-tabs>
  {area}/         dashboard/ websites/ leads/ … one folder per screen area
  sites/          public website themes (Phase 1)
lang/{ar,en}/     ui.php · nav.php · {module}.php
tests/Feature/{Module}/   tests/Unit/   tests/Arch/
```

## Consequences

- `php artisan make:*` works when given the full class path from `App`, for example `php artisan make:model App/Modules/Crm/Models/Lead`. Without the `App/` prefix, Laravel puts the class under its default folder (`App\Models\Modules\…`).
- A cross-module reaction goes through an event, not a direct call into another module's internals.
- A new module is: a folder, a provider, one line in `bootstrap/providers.php`. The arch tests pick it up automatically.
- Layouts are anonymous components registered under the `layouts` namespace, so pages write `<x-layouts::app :title="…">` while files stay in `resources/views/layouts`.

## Alternatives considered

- **Flat `app/`:** zero setup, but no boundaries; hard to see what belongs to which domain by Phase 3.
- **Package-style modules (routes, views, migrations inside each module, e.g. nwidart/laravel-modules):** stronger isolation, but a new dependency and non-standard paths that tools do not understand.
