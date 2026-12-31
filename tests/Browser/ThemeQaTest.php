<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Http\Origin;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Routing\UrlGenerator;

/*
 * The theme QA pass (P2-15, S12-04 and S12-05) in a real browser. Every theme, on a website
 * built from the preset that shows its signature sections, in Arabic and English, on a phone
 * (375 px wide) and a desktop (1280 px):
 *
 * - the page fits the screen, with the right lang and dir, and runs without a JavaScript or
 *   console error or a failed request;
 * - on the phone, the largest contentful paint comes before 2.5 s and the layout shifts add up
 *   to less than 0.1 (measured in the page with PerformanceObserver);
 * - the keyboard reaches every control with a visible focus: the skip link first, which leads
 *   into the main content, then the language switcher, the header button, the menu button and
 *   the form fields; the menu opens with Enter and closes with Escape, back on its button, and
 *   in the minimal header it does so on the desktop too;
 * - full-page screenshots go to tests/Browser/Screenshots (git-ignored) for review.
 *
 * One website per theme serves both languages and both screens. Each screen is a browser
 * context that first opens the site's robots.txt, so the probe below is installed before
 * any page loads and sees its console from the first line. Transitions are switched off
 * before the keyboard checks, so every style is read in its final state.
 */

/**
 * Each theme with the preset whose sections show it best. Executive has no preset of its own;
 * the Freelancer preset's sections are the ones it restyles.
 *
 * @return array<string, array{string, string}>
 */
function themeQaThemes(): array
{
    return [
        'Minimal (Consultant preset)' => ['minimal', 'consultant'],
        'Modern (Portfolio preset)' => ['modern', 'portfolio'],
        'Executive (Freelancer preset)' => ['executive', 'freelancer'],
        'vCard (CV preset)' => ['vcard', 'cv'],
        'Tech (Tech preset)' => ['tech', 'tech'],
        'Modern (Designer preset)' => ['modern', 'designer'],
        'Minimal (Photographer preset)' => ['minimal', 'photographer'],
        'Tech (Video editor preset)' => ['tech', 'video_editor'],
    ];
}

/**
 * A published website on the theme, from the preset, in Arabic and English, with a profile,
 * three services and, for the CV preset, the profile lists its tabs show.
 */
function themeQaWebsite(string $theme, string $preset): Website
{
    $workspace = Workspace::factory()->create(['default_locale' => 'ar']);

    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($workspace, $theme, $preset): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
        Service::factory()->create(['name' => ['ar' => 'هوية بصرية كاملة', 'en' => 'Full brand identity']]);
        Service::factory()->create(['name' => ['ar' => 'تصميم مواقع', 'en' => 'Website design']]);

        if ($preset === 'cv') {
            Experience::factory()->count(2)->create();
            Education::factory()->create();
            Skill::factory()->count(5)->create();
            Project::factory()->count(2)->create();
            Certification::factory()->create();
        }

        $website = app(CreateWebsite::class)->handle("QA {$theme}", app(PresetRegistry::class)->find($preset), [Locale::Arabic, Locale::English], $theme);
        $website->update(['slug' => "qa-{$theme}"]);
        app(PublishWebsite::class)->handle($website, $workspace->owner);

        return $website;
    });
}

/**
 * Publishes the website again with the given page chrome (P2-08) on its theme.
 *
 * @param  array<string, mixed>  $chrome
 */
function themeQaRepublish(Website $website, array $chrome): void
{
    $workspace = Workspace::query()->findOrFail($website->workspace_id);

    app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($website, $workspace, $chrome): void {
        $website->update(['theme' => [$website->template_key => $chrome]]);
        app(PublishWebsite::class)->handle($website, $workspace->owner);
    });
}

/**
 * The script installed in every page of a QA browser context: it collects console errors and
 * warnings, failed loads, LCP and CLS, and every keyboard focus with whether it shows.
 * LCP is reported with the moment the first byte of the page arrived, so the budget can
 * leave out the test server's response time: PHP's built-in server answers one request at a
 * time and its wait swings by seconds on a busy machine, which says nothing about the theme.
 *
 * A focus shows when the element has a visible outline, or looks different from its resting
 * state (border, ring, background, colour or underline), itself or through its label.
 */
function themeQaProbe(): string
{
    return <<<'JS'
        (() => {
            const qa = { problems: [], lcp: null, cls: 0, focusLog: [], rest: new WeakMap(), ids: new WeakMap(), nextId: 1 };
            window.themeQa = qa;

            for (const level of ['error', 'warn']) {
                const original = console[level].bind(console);
                console[level] = (...args) => {
                    qa.problems.push(`console.${level}: ` + args.map((arg) => String(arg)).join(' '));
                    original(...args);
                };
            }
            window.addEventListener('error', (event) => {
                if (event.target instanceof Element) {
                    qa.problems.push('failed to load: ' + (event.target.currentSrc || event.target.src || event.target.href));
                }
            }, true);
            window.addEventListener('unhandledrejection', (event) => qa.problems.push('unhandled rejection: ' + String(event.reason)));

            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    qa.lcp = entry.startTime;
                }
            }).observe({ type: 'largest-contentful-paint', buffered: true });
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    if (! entry.hadRecentInput) {
                        qa.cls += entry.value;
                    }
                }
            }).observe({ type: 'layout-shift', buffered: true });

            const controls = 'a[href], button, input, select, textarea, summary, iframe, [tabindex], [contenteditable]';
            const transparent = (color) => color === 'transparent' || /^rgba\(.*,\s*0\)$/.test(color);
            const look = (el) => {
                if (! el) {
                    return '';
                }
                const style = getComputedStyle(el);

                const outline = style.outlineStyle === 'none' ? 'none' : [style.outlineStyle, style.outlineWidth, style.outlineColor].join(' ');

                return [outline, style.boxShadow, style.borderTopColor, style.borderBottomColor, style.backgroundColor, style.color, style.textDecorationLine].join('|');
            };
            const lookWithLabel = (el) => look(el) + '#' + look(el.closest('label'));
            const outlined = (el) => {
                const style = getComputedStyle(el);

                return style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) > 0 && ! transparent(style.outlineColor);
            };
            const idOf = (el) => {
                if (! qa.ids.has(el)) {
                    qa.ids.set(el, qa.nextId++);
                }

                return qa.ids.get(el);
            };
            const flags = ['data-skip-link', 'data-language-link', 'data-header-action', 'data-menu-button'];
            const describe = (el) => ({
                id: idOf(el),
                what: el.tagName.toLowerCase()
                    + (el.getAttribute('name') ? `[name=${el.getAttribute('name')}]` : '')
                    + flags.filter((flag) => el.hasAttribute(flag)).map((flag) => `[${flag}]`).join('')
                    + ` "${(el.innerText || el.value || el.getAttribute('aria-label') || '').trim().replace(/\s+/g, ' ').slice(0, 40)}"`,
                skip: el.hasAttribute('data-skip-link'),
                inMain: el.closest('main') !== null,
                inMenu: el.closest('#site-menu') !== null,
            });
            const tabbable = (el) => el.tabIndex >= 0
                && ! el.disabled
                && el.type !== 'hidden'
                && el.closest('[inert], [aria-hidden="true"]') === null
                && el.checkVisibility({ opacityProperty: true, visibilityProperty: true });
            const firstOfGroup = (list) => {
                const groups = new Set();

                return list.filter((el) => {
                    if (el.type !== 'radio') {
                        return true;
                    }
                    if (groups.has(el.name)) {
                        return false;
                    }
                    groups.add(el.name);

                    return true;
                });
            };

            document.addEventListener('focusin', (event) => {
                const el = event.target;
                if (! (el instanceof Element)) {
                    return;
                }
                const rect = el.getBoundingClientRect();
                qa.focusLog.push({
                    ...describe(el),
                    onScreen: rect.width > 1 && rect.height > 1,
                    shows: outlined(el) || (qa.rest.has(el) && qa.rest.get(el) !== lookWithLabel(el)),
                });
            });

            /*
             * Switches transitions off, takes every control's resting look, and returns how many
             * stops Tab makes on the page and the controls it must reach.
             */
            qa.prepare = () => {
                if (! document.getElementById('theme-qa-still')) {
                    const style = document.createElement('style');
                    style.id = 'theme-qa-still';
                    style.textContent = '*, *::before, *::after { transition: none !important; animation: none !important; scroll-behavior: auto !important; }';
                    document.head.append(style);
                }
                const root = document.documentElement;
                root.tabIndex = -1;
                root.focus({ preventScroll: true });
                root.blur();
                root.removeAttribute('tabindex');
                for (const el of document.querySelectorAll(controls)) {
                    qa.rest.set(el, lookWithLabel(el));
                }
                qa.focusLog = [];
                const stops = firstOfGroup(Array.from(document.querySelectorAll(controls)).filter(tabbable));
                const targets = stops.filter((el) => el.matches('[data-skip-link], [data-language-link], [data-header-action], [data-menu-button], form[id^="form-"] :is(input, select, textarea, button)'));

                return { stops: stops.length, targets: targets.map(describe) };
            };
            qa.focus = (selector) => {
                const el = Array.from(document.querySelectorAll(selector)).find(tabbable);
                el?.focus();

                return el ? describe(el) : null;
            };
            qa.active = () => (document.activeElement && document.activeElement !== document.body ? describe(document.activeElement) : null);
            qa.walked = () => qa.focusLog.length > 1 && (qa.focusLog.slice(1).some((stop) => stop.skip) || qa.active() === null);
            qa.focusTabWithForm = () => {
                const panels = Array.from(document.querySelectorAll('[role="tabpanel"]'));
                const index = panels.findIndex((panel) => panel.querySelector('form[id^="form-"]') !== null && ! panel.checkVisibility());
                const tab = index < 0 ? null : document.querySelectorAll('[role="tab"]')[index];
                tab?.focus();

                return tab ? describe(tab) : null;
            };
            qa.formShown = () => Array.from(document.querySelectorAll('form[id^="form-"]')).some((form) => form.checkVisibility());
            qa.menuOpen = () => Array.from(document.querySelectorAll('#site-menu')).some((menu) => menu.checkVisibility());
            qa.report = () => ({
                lang: document.documentElement.lang,
                dir: document.documentElement.dir,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                problems: [
                    ...qa.problems,
                    ...performance.getEntriesByType('resource').filter((entry) => entry.responseStatus >= 400).map((entry) => `HTTP ${entry.responseStatus}: ${entry.name}`),
                ],
                lcp: qa.lcp,
                responseStart: performance.getEntriesByType('navigation')[0]?.responseStart ?? 0,
                cls: qa.cls,
            });
        })();
        JS;
}

/**
 * A browser context for the website at the origin, on a phone or a 1280 px desktop, with the
 * probe installed.
 */
function themeQaScreen(string $origin, string $screen): mixed
{
    $page = $screen === 'phone'
        ? visit($origin.'/robots.txt')->on()->mobile()->assertNoJavaScriptErrors()
        : visit($origin.'/robots.txt')->resize(1280, 800);
    $page->page()->context()->addInitScript(themeQaProbe());

    return $page;
}

/**
 * Presses a key on whatever has the focus, the way a visitor does.
 */
function themeQaPress(mixed $page, string $key, int $times = 1): void
{
    for ($press = 0; $press < $times; $press++) {
        $page->page()->keyDown($key);
        $page->page()->keyUp($key);
    }
}

/**
 * Opens the page and checks what every page must pass: lang and dir, no horizontal scroll,
 * no error, and on the phone the paint and layout-shift budget. Saves a screenshot.
 */
function themeQaCheckPage(mixed $page, string $url, string $label, Locale $locale, bool $measure): void
{
    $page->navigate($url)->assertNoJavaScriptErrors();

    if ($measure) {
        $page->assertScript('window.themeQa.lcp !== null', true);
    }

    $report = $page->script('window.themeQa.report()');

    expect($report['lang'])->toBe($locale->value, "{$label}: lang")
        ->and($report['dir'])->toBe($locale->direction(), "{$label}: dir")
        ->and($report['overflow'])->toBeLessThanOrEqual(0, "{$label}: the page scrolls sideways")
        ->and($report['problems'])->toBe([], "{$label}: console errors or failed requests");

    if ($measure) {
        expect($report['lcp'] - $report['responseStart'])->toBeLessThan(2500, "{$label}: LCP after the first byte")
            ->and($report['cls'])->toBeLessThan(0.1, "{$label}: CLS");
    }

    $page->screenshot(true, 'theme-qa-'.str_replace(' ', '-', $label));
}

/**
 * Tabs through the whole page from the top: the skip link comes first, every control shows its
 * focus, and the language switcher, the header button, the menu button and the form fields are
 * all reached. Then the skip link leads into the main content.
 */
function themeQaCheckTabbing(mixed $page, string $label): void
{
    $plan = $page->script('window.themeQa.prepare()');
    themeQaPress($page, 'Tab', $plan['stops'] + 1);

    for ($round = 0; $round < 10 && ! $page->script('window.themeQa.walked()'); $round++) {
        themeQaPress($page, 'Tab', 5);
    }

    $log = $page->script('window.themeQa.focusLog');

    $reached = array_column($log, 'id');
    $missed = array_column(array_filter($plan['targets'], fn (array $target): bool => ! in_array($target['id'], $reached, true)), 'what');
    $hidden = array_column(array_filter($log, fn (array $stop): bool => ! $stop['shows'] || ! $stop['onScreen']), 'what');

    expect($log)->not->toBeEmpty("{$label}: Tab reached nothing")
        ->and($log[0]['skip'])->toBeTrue("{$label}: the first Tab stop is {$log[0]['what']}, not the skip link")
        ->and($missed)->toBe([], "{$label}: Tab never reached these controls")
        ->and(array_values(array_unique($hidden)))->toBe([], "{$label}: these controls show no focus");

    $page->script('window.themeQa.focus("[data-skip-link]")');
    themeQaPress($page, 'Enter');
    $page->assertScript('location.hash', '#top');
    themeQaPress($page, 'Tab');
    $page->assertScript('window.themeQa.active()?.inMain === true', true);
}

/**
 * The menu button opens the menu with Enter, Tab goes into it, and Escape closes it and puts
 * the focus back on the button.
 */
function themeQaCheckMenu(mixed $page, string $label): void
{
    $page->script('window.themeQa.prepare()');
    $button = $page->script('window.themeQa.focus("[data-menu-button]")');

    expect($button)->not->toBeNull("{$label}: no menu button on the screen");

    themeQaPress($page, 'Enter');
    $page->assertScript('window.themeQa.menuOpen()', true)
        ->assertAttribute('[data-menu-button]:visible', 'aria-expanded', 'true');

    themeQaPress($page, 'Tab');
    $page->assertScript('window.themeQa.active()?.inMenu === true', true);

    themeQaPress($page, 'Escape');
    $page->assertScript('window.themeQa.menuOpen()', false)
        ->assertScript('window.themeQa.active()?.id === '.$button['id'], true)
        ->assertAttribute('[data-menu-button]:visible', 'aria-expanded', 'false');
}

/**
 * Every keyboard check of a screen: tabbing through the page, again through a tab that holds a
 * form (vCard puts the contact section in a tab, opened here with Enter), and the menu when its
 * button is on the screen.
 */
function themeQaCheckKeyboard(mixed $page, string $label): void
{
    themeQaCheckTabbing($page, $label);

    if ($page->script('window.themeQa.focusTabWithForm()') !== null) {
        themeQaPress($page, 'Enter');
        $page->assertScript('window.themeQa.formShown()', true);
        themeQaCheckTabbing($page, "{$label} (form tab)");
    }

    if ($page->script('Array.from(document.querySelectorAll("[data-menu-button]")).some((button) => button.checkVisibility())')) {
        themeQaCheckMenu($page, $label);
    }
}

it('passes the theme QA in both languages on a phone and a desktop', function (string $theme, string $preset): void {
    $website = themeQaWebsite($theme, $preset);
    $origin = SiteAddress::url($website->slug);

    /** @var UrlGenerator $url */
    $url = app('url');
    $url->useAssetOrigin((string) Origin::of($origin));

    $phone = themeQaScreen($origin, 'phone');
    $desktop = themeQaScreen($origin, 'desktop');

    foreach (['ar' => '/', 'en' => '/en'] as $language => $path) {
        $locale = Locale::from($language);

        themeQaCheckPage($phone, $origin.$path, "{$theme} {$language} phone", $locale, measure: true);
        themeQaCheckKeyboard($phone, "{$theme} {$language} phone");

        themeQaCheckPage($desktop, $origin.$path, "{$theme} {$language} desktop", $locale, measure: false);
        themeQaCheckKeyboard($desktop, "{$theme} {$language} desktop");
    }

    themeQaRepublish($website, ['header' => 'minimal']);
    themeQaCheckPage($desktop, $origin.'/?header=minimal', "{$theme} ar desktop minimal-header", Locale::Arabic, measure: false);
    themeQaCheckMenu($desktop, "{$theme} ar desktop minimal-header");
})->with(themeQaThemes());
