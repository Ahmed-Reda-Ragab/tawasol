# ADR-001: Arabic-first, with a per-website language mode

- **Status:** Accepted
- **Date:** 2026-12-27
- **Plan ref:** D2, §10

## Context

The first market is Egypt. Most owners will work in Arabic, but many freelancers and consultants sell to clients abroad and need an English site. Some want both. Retrofitting right-to-left support late is expensive: every layout, icon and spacing utility has to be revisited.

## Decision

- Arabic is the default locale (`APP_LOCALE=ar`); English is the fallback (`APP_FALLBACK_LOCALE=en`).
- **Dashboard language** is a per-user setting. Until P0-09 adds the user preference, it resolves from the session (language switcher), then the browser's `Accept-Language`, then Arabic.
- **Website language** is set per website, independent of the dashboard: `ar` only, `en` only, or both. Phase 1 ships single-language sites; Phase 2 adds the second language with a URL prefix, a switcher and `hreflang`.
- RTL from day 1: `<html dir>` comes from the locale, and views use Tailwind's logical utilities only (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`, `text-start`). A test fails the build on physical utilities (`ml-`, `pr-`, `text-left`…).
- Numbers use Western digits in both languages by default; dates use Carbon's locale; money is stored in minor units and formatted through one helper.
- Every UI string lives in `lang/ar` and `lang/en` with the same keys; a test checks key parity.

## Consequences

- Every screen is checked in Arabic before it is done (Definition of Done).
- Translatable content (profile, services, sections) is stored as JSON per locale.
- Emails and notifications need RTL templates.
- Adding a third language later means a new `lang/` folder and a new enum case, not a redesign.

## Alternatives considered

- **English-first, Arabic later:** cheaper at the start, but forces a second pass over every view and loses the main market's first impression.
- **One language per workspace:** simpler, but does not serve owners who sell to both local and foreign clients.
