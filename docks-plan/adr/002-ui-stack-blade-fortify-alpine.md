# ADR-002: Blade, Fortify and Alpine.js for every interface

- **Status:** Accepted
- **Date:** 2026-12-27
- **Plan ref:** D3, §12.1

## Context

One developer builds the whole product. The interfaces are the owner dashboard, the auth pages, the platform admin, the website editor and the public websites. The editor needs small interactions (drag-and-drop, tabs, live preview); nothing needs a single-page app.

## Decision

- **Blade** renders all pages: shared layouts (`app`, `guest`, `admin`, `preview`), partials and a reusable UI kit of Blade components (ADR-006).
- **Laravel Fortify** provides the auth backend; we write our own Blade views for register, login, verification, password reset and 2FA.
- **Alpine.js** handles small client-side behaviour: menus, tabs, modals, the editor's section list. **SortableJS** is added when drag-and-drop arrives (Phase 1 editor).
- Native browser features come first where they cover the need (for example `<dialog>` for modals, which handles focus and Escape).
- Controllers, Form Requests and Policies stay the standard Laravel way.

## Consequences

- No build step beyond Vite; no client-side routing or state store.
- We build and maintain our own components instead of getting Filament's tables and forms for free. The UI kit in Sprint 1 pays this cost once.
- Any new JavaScript framework or Alpine plugin needs the owner's approval first.

## Alternatives considered

- **Livewire:** good fit for the editor's live preview, but adds a second mental model. Can be added later for specific screens without rewriting Blade views.
- **Filament for dashboard and admin:** fastest CRUD, but its look and RTL behaviour are harder to control for an owner-facing product. Still a candidate for the internal admin if it grows.
- **Inertia + Vue/React:** more power than needed, and two codebases' worth of tooling for one developer.
