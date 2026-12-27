# Modules

Domain code lives here, one folder per module (ADR-006, plan §12.2–§12.4). Shared code that every module may use lives in `app/Support`.

## Layout

```text
app/Modules/{Module}/
  Contracts/          PUBLIC  interfaces other modules may call
  DTOs/               PUBLIC  readonly data passed across modules
  Events/             PUBLIC  things that happened (LeadCreated…)
  Actions/                    one use case per class (CreateLeadFromSubmission)
  Enums/
  Http/Controllers/           resourceful: index, show, create, store, edit, update, destroy, __invoke
  Http/Requests/              Form Requests, suffixed Request
  Jobs/                       queued (ShouldQueue)
  Listeners/                  auto-discovered (bootstrap/app.php)
  Models/                     Eloquent models
  Policies/                   auto-discovered: Models\Lead → Policies\LeadPolicy
  Services/                   domain operations used by Actions
  Providers/{Module}ServiceProvider.php
```

Create a folder only when it gets its first class. Empty placeholder folders are not kept.

## The rules

1. **Public vs private.** Another module may use your `Contracts`, `DTOs` and `Events`, and nothing else. Your models, actions and services are private, as are your tables. Factories, seeders and tests are the only exceptions.
2. **Cross-module calls go through a contract.** If the leads inbox needs a website's name, `Sites` exposes a small query interface in `Sites/Contracts` and binds it in `SitesServiceProvider::register()`.
3. **Cross-module reactions go through events.** `Crm` dispatches `LeadCreated`; `Notifications` listens. The dispatcher never knows who listens.
4. **`App\Support` never depends on a module.** It is the shared kernel: tenancy, localization, value objects.
5. **Every module has one provider**, extending Laravel's `ServiceProvider`, listed in `bootstrap/providers.php`.

`tests/Arch/ModulesTest.php` checks all of this for every folder here, plus naming: controllers end in `Controller`, requests extend `FormRequest`, DTOs are readonly, contracts are interfaces, jobs are queued. Run it with `php artisan test --testsuite=Arch`.

## Adding a module

```bash
php artisan make:provider App/Modules/Crm/Providers/CrmServiceProvider   # also registers it
php artisan make:model App/Modules/Crm/Models/Lead -f
php artisan make:controller App/Modules/Crm/Http/Controllers/LeadController --resource
php artisan make:request App/Modules/Crm/Http/Requests/StoreLeadRequest
php artisan make:policy App/Modules/Crm/Policies/LeadPolicy --model=App/Modules/Crm/Models/Lead
composer lint                                                            # adds declare(strict_types=1) to the new files
```

- Always start the class path with `App/`. Without it, Laravel puts the class in its default folder (`App\Models\Modules\…`).
- `-f` writes the factory to `database/factories/Modules/Crm/Models/LeadFactory.php`. The model finds it from its name (`Lead::factory()`), and finds `LeadPolicy` the same way. The factory cannot guess its model from a module path, so add `protected $model = Lead::class;` to it.
- Generated files lack `declare(strict_types=1)`. `composer lint` adds it; until then the Arch suite fails on purpose.

## Where everything else goes

Only PHP classes live in the module folder. Everything else stays in Laravel's standard locations, so `make:*`, Boost and the IDE keep working:

| What | Where |
|---|---|
| Routes | `routes/web.php`, grouped and commented by module |
| Migrations | `database/migrations` |
| Factories, seeders | `database/factories/Modules/{Module}/…`, `database/seeders` |
| Views | `resources/views/{area}/…`, using the layouts and UI kit (ADR-006) |
| Translations | `lang/ar/{module}.php` and `lang/en/{module}.php`, same keys in both |
| Tests | `tests/Feature/{Module}/…` |
