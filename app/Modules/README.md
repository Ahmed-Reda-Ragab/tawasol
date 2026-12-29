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

Create a folder only when it gets its first class. Empty placeholder folders are not kept. A module may add a folder of its own for a kind of class it has many of (Sites has `Sections/`, `Presets/` and `Exceptions/`). Such a folder is private, like every layer that is not public.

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

## Workspace-owned data

Most module data belongs to one workspace. The full decision is [ADR-007](../../docks-plan/adr/007-workspace-tenancy.md); this is the checklist for a new workspace-owned model.

1. **Migration:** `$table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();` (indexed by the foreign key).
2. **Model:** `use BelongsToWorkspace;` from `App\Support\Tenancy`. Do not put `workspace_id` in `$fillable`; the trait fills it on create and refuses a different value or a move.
3. **Policy:** extend `WorkspaceRecordPolicy`. Use `withinWorkspace()` for `viewAny` and `create`, and `inCurrentWorkspace($record)` for abilities on a record. Another workspace's record is a 404, never a 403.
4. **Routes:** inside the `['auth', 'workspace']` group in `routes/web.php`, so route model binding is already scoped.
5. **Isolation test:** one per resource, in `tests/Feature/{Module}/`:

   ```php
   it('keeps leads inside their workspace', function (): void {
       workspaceIsolation(fn (): Lead => Lead::factory()->create())
           ->list(route('leads.index'), fn (Lead $lead): string => $lead->name)
           ->view(fn (Lead $lead): string => route('leads.show', $lead))
           ->update(fn (Lead $lead): string => route('leads.update', $lead), ['name' => 'Changed'])
           ->delete(fn (Lead $lead): string => route('leads.destroy', $lead))
           ->assert();
   });
   ```

**Rules that follow from the trait:**

- Never filter by `workspace_id` by hand, never read it from a request, and never use `DB::table()` on a workspace-owned table.
- Code with no request (commands, seeders, data fixes) runs inside `app(CurrentWorkspace::class)->runAs($workspace, fn () => …)`. Without it, the query throws `MissingWorkspaceContext`; that is the point.
- Queued jobs need nothing: the workspace they were dispatched from is restored before they run.
- Reading across workspaces is for platform admin and system code only, through `Model::withoutWorkspaceScope()`.
- Other modules learn about the current workspace from `CurrentWorkspace` and its `WorkspaceContext` DTO, never from the `Workspace` model.
- A model may skip the trait only with a reason in `UNSCOPED_ON_PURPOSE` (`tests/Feature/Support/Tenancy/WorkspaceOwnedModelsTest.php`). Today that is `WorkspaceMember` alone. The test fails for any other model with a `workspace_id` column.
- A plan limit backed by your data needs a meter. Register it in your provider's `boot()`, once `Entitlements` is resolved, so booting does not build it on every request:

  ```php
  $this->callAfterResolving(Entitlements::class, static function (Entitlements $entitlements): void {
      $entitlements->meterUsing('websites.max', static fn (): int => Website::query()->count());
  });
  ```

  `Entitlements` calls the meter inside the workspace being checked, so the scoped count is correct. Check the limit in the action that creates the record, so no route can skip it (`CreateWebsite` throws `WebsiteLimitReached`).

In tests, `enterWorkspace()` (tests/Pest.php) creates a workspace and makes it current.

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

## Sites: sections, presets and themes

A website page is a list of stored sections. Each one is drawn by a **section type** (fields, rules, defaults, live data) through a **section view** (markup): the theme's own view when it has one, else the shared view. Presets decide which sections a new website starts with. Plan §5.1–§5.7 has the full design.

| To add | Do this |
|---|---|
| A section type | A class in `Sites/Sections/` extending `AbstractSectionType`: `key()`, `category()`, `fields()`, `variants()` (default first) and `defaults()`. Override `viewData()` to read live data through another module's contract, and `defaultBinding()` for its binding. Add it to `SitesServiceProvider::SECTION_TYPES`. Field labels and default copy go in `lang/*/sections.php`. |
| A variant | Add it to `variants()` and add its shared view; a theme adds its own view only to restyle it. A section whose variant has neither view is skipped and logged, never shown raw. |
| A section view | Shared: `resources/views/sites/sections/{type}/{variant}.blade.php`, styled with the theme tokens only (`bg-page`, `bg-surface`, `text-ink`, `text-muted`, `border-line`, `bg-primary`, `text-on-primary`, `text-accent`, `font-heading`, `rounded-site`…), so it fits every theme. A theme overrides it with `resources/views/sites/themes/{theme}/sections/{type}/{variant}.blade.php`. Wrap the markup in `<x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="…">` (`as="footer"` for a footer): it prints the unique anchor (`gallery`, `gallery-2`), the tone and the id the editor scrolls to. A tone only re-maps the colour variables (`resources/css/sites/_section.css`), so never write per-tone classes. A view receives `$content` (one language, already upgraded), `$settings`, `$anchor`, `$tone`, `$sectionId`, `$site` (`SiteContext`: language, live profile, preview flag) and whatever `viewData()` returns. Words that are not content use the website language: `__('site.…', [], $site->locale->value)`. Print rich text with `<x-sites.rich-text>`, which purifies it again. Mark a filled call-to-action with `site-button` (`site-button-on-primary` on a primary band, `site-button-secondary` for an outlined one), so the owner's button style (solid, outline or pill, `body[data-buttons]`) reaches it. |
| A field type | A `final readonly` DTO in `Sites/DTOs/Fields/` extending `Field`: `type()`, `valueRules()`, `sanitize()`, and `translatable()` (false for anything that is the same in every language, such as an image, a number or a URL). `SectionForm` builds the rules, attributes and sanitizing from it, and copies shared values from the default language. In the editor, add a `@case` for its `type()` in `components/sections/field.blade.php` (and in `item-field.blade.php` if it can sit in a list), name its inputs `content[{lang}][key]`, put any behaviour in an Alpine factory under `resources/js/editor/fields/` registered in `registerEditor()`, and dispatch a bubbling `change` so autosave sees it. Errors and missing-translation badges then work with no extra code. Tests: `SectionFieldsTest`, `SectionEditorFieldsTest`. |
| An image | Use an `ImageField` (followed by a translated `image_alt` text field) or a `GalleryField`. The value is a library image uuid; on save `ImageInWebsiteLibrary` refuses any image that is not in this website's library. In a view print `<x-sites.image :uuid :alt sizes="…" :preview="$site->preview" />`: `SectionRenderer` preloads every image of the page in one query, the preview shows an upload placeholder for a missing image, and a public page prints nothing. `SiteImage::$full` is the largest size, for lightboxes. |
| Editor labels | A new type needs its name in `lang/*/sections.php` (`types`), a one-line description in `lang/*/editor.php`, and a name for each new variant, in both languages (`SectionLabelsTest` fails when one is missing). A new variant name also gets a small wireframe in `resources/views/websites/editor/wireframe.blade.php` for the add-section picker and the Look tab. |
| A breaking field change | Bump `schemaVersion()` and convert older content in `upgrade()`. Stored sections keep their version until they are saved again. |
| A theme | An entry in `Sites/Themes/Themes::all()`: colour tokens, a heading and a body font alias from `vite.config.js`, and a radius. The tokens become `--site-*` CSS variables, so they are validated strictly. Then add `resources/css/sites/{theme}.css` (copy a sibling: it maps the variables to Tailwind colours, imports `_section.css` and scans the shared views; set `--site-anchor-offset` if the header is sticky), list the theme in `vite.config.js`, write `resources/views/sites/themes/{theme}/layout.blade.php` (it gets `$sections`, `$nav` and `$headerButton`, drawn with `<x-sites.header-button>`; link to `$section->anchor`, never to the type; it also honours the owner's page chrome, `$header` (`HeaderLayout`), `$stickyHeader`, `$footer` (`FooterLayout`), and puts `$languageLinks` in its header, reusing `sites/partials/menu-button`, `menu-panel`, `footer-columns` and `language-links`; give its own defaults in the theme's entry), add views only for the sections it restyles, and name it in `lang/*/themes.php`. `ThemesTest` fails until every piece exists, and `SectionRenderingTest` runs every section in every theme and in the shared views. |
| A preset | An entry in `Sites/Presets/Presets::all()` with its theme and its section keys in order, plus, by type key, the variant a section starts with (`variants`) and its starting `tone` and `in_menu` (`settings`). `PresetRegistry` refuses an unknown variant or setting when the preset is registered. Its name, description and demo copy go in `lang/*/presets.php` under the preset key; the demo copy for a section overrides that type's defaults, and `CreateWebsite` cleans it like an editor save. Tests: `PresetsTest`. |
| A section of profile items | A class in `Sites/Sections/` extending `ProfileCollectionSection` (experience, education, skills, projects, certifications): `key()` is the list's key in `Profile\Contracts\ProfileCollections`, plus `variants()`, `defaultLimit()` and `items()`, which calls the contract. It implements `ChoosesItems`, so the editor's Content tab adds "Items to show" (`websites/editor/items`): every item or chosen ids, and a limit of 1 to 24, saved by `UpdateSectionRequest` as the binding `{source, ids, limit}`. Views get `$items` (the contract's DTOs, in the page language) and print nothing without items except a hint in the preview. Project images are `ProfileImage` DTOs with their URLs (workspace media, not the website library): print them with `<x-sites.image :image="…">`. Tests: `ProfileSectionsTest`, `ProfileSectionEditorTest`. |
| A form section | A class in `Sites/Sections/` extending `FormSectionType` (category Form): `formType()` and its default visitor fields. It inherits the shared copy fields, the field switches and up to 5 custom questions. Its view prints `<x-sites.form :schema="$form" :site="$site" :section-id="$sectionId" />`, which builds the inputs from the `FormSchema`; the server validates a submission against the same schema read from the published snapshot. The name stays shown and required, and the phone or the email must too. Tests: `FormSchemaTest`, `FormSectionsTest`, `FormSectionEditorTest`. |

`SectionForm` turns a type's fields into the editor form (`<x-sections.form>`) with rules per website language. Content is stored per language, but only text is translated: a field whose `translatable()` is false (image, toggle, select, number, icon, URL) is validated in the website's default language and copied into the others on save. Repeater and gallery items take the default language's count and order, and each keeps a stable `id` that matches it across languages. `SectionRenderer` draws the visible sections of a page in order, and `sites/page.blade.php` wraps them in the theme's layout with its fonts, variables and stylesheet. The menu lists the sections whose `settings.in_menu` is on (by default about, services and contact), labelled with their title. Themes only change the look: switching one never touches the stored sections. Tests: `tests/Feature/Sites/`.
