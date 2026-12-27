# ADR-008: Translations, media and rich text through three Spatie/Purify packages, adapted to workspaces

- **Status:** Accepted
- **Date:** 2026-12-27
- **Plan ref:** §10 (translatable content), §11.1 (conventions), §5.7 (rich text), §12.7 (package candidates); roadmap P1-01, P1-03

## Context

Sprint 3 starts the content the product is about: the professional profile, the services catalog and website sections. That content is written in Arabic, English or both; it includes an avatar now and more media in Phase 2; and some section fields hold formatted text. Each of these could be built in-house, but each has well-known traps (fallback rules, image conversions, HTML sanitizing). The owner approved three packages on 2026-12-27.

## Decision

**1. `spatie/laravel-translatable` for translated fields.**

- Translated attributes are JSON columns keyed by locale: `{"ar": "…", "en": "…"}`, declared in the model's `$translatable`.
- Fallback is global (AppServiceProvider): the app fallback locale, then **any** locale with a value. A dashboard list in Arabic still shows a service written only in English. Public websites never rely on fallback: a site renders only the languages it is configured for, and pre-publish checks (P1-09) require every field in those languages.
- Validation is per locale (`name.ar`, `name.en`). Which locales are required is decided by the screen: profile and services require the workspace's default locale; section content requires the website's locales.
- Columns used in `where` or `orderBy` stay relational; translated JSON is not queried (ADR-003: no engine-specific SQL).

**2. `spatie/laravel-medialibrary` for uploads, owned by the `Media` module.**

- `App\Modules\Media\Models\Media` extends the package model and uses `BelongsToWorkspace`. The `media` table has `workspace_id` and `ulidMorphs('model')`, because owning models have ULID keys.
- Files are stored at `workspaces/{workspace_id}/{media uuid}/file.{ext}` (`WorkspacePathGenerator`, `NeutralFileNamer`). The uuid keeps URLs from being guessed in order, and the owner's original file name never appears in a URL; it stays in the `name` column.
- **Originals are private, conversions are public.** A collection that is shown publicly stores the original on the `local` disk and its conversions on `public`. Conversions are re-encoded by GD, which drops EXIF data, so a phone photo's GPS location is never published. Pages only print conversion URLs.
- Other modules attach files to their own models with the package's `InteractsWithMedia`, and never reference the `Media` class (ADR-006 module boundaries).
- `Relation::requireMorphMap()` is on: polymorphic columns store aliases (`professional_profile`), never class names. Each module maps its own models in its provider.

**3. `stevebauman/purify` (HTML Purifier) for rich text.**

- One allowlist, `config/purify.php` → `default`: `h3, h4, p, br, strong, b, em, i, u, s, ul, ol, li, blockquote, a[href|title]`. No images, inline styles, classes or scripts. Links are limited to `http`, `https`, `mailto` and `tel` and get `rel="nofollow"`.
- Rich text is purified **when saved and again when rendered**. It is the only content printed unescaped (`{!! !!}`), and only from the purifier's output.

## Consequences

- New translated models follow one pattern: JSON column, `$translatable`, per-locale rules, `HasTranslations`.
- Every upload is workspace-scoped and covered by the isolation rules in ADR-007. `WorkspaceOwnedModelsTest` now also checks `Media`.
- Deleting a workspace deletes its `media` rows by cascade, but not the files. Account deletion (P3-13) must also remove `workspaces/{id}/` from both disks.
- Image conversions need GD with WebP support on every server (present locally; part of the staging checklist, P0-13).
- Queued conversions run in the dispatching workspace automatically (ADR-007); avatar conversions run inline because they are small.

## Alternatives considered

- **In-house JSON cast for translations:** no dependency, but we would own fallback, locale queries and tests. Revisit only if the package blocks a Laravel upgrade.
- **Plain `Storage` for the avatar, medialibrary later (P2-03):** less setup now, but a second migration of every image later. The owner chose to adopt medialibrary now.
- **Deferring rich text to Phase 2:** none of the five Phase 1 sections needs it, but the owner chose to ship the field type with P1-03 so the section framework is complete from the start.
- **`mews/purifier` or a regex-based sanitizer:** the former is the same engine with an older API; regex sanitizing is unsafe.
