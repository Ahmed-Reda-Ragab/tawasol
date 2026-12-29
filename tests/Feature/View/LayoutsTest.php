<?php

declare(strict_types=1);

use App\Enums\Locale;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

describe('app layout', function (): void {
    it('sets the document language and direction from the locale', function (string $locale, string $direction): void {
        app()->setLocale($locale);

        $this->blade('<x-layouts::app>Body</x-layouts::app>')
            ->assertSee('lang="'.$locale.'" dir="'.$direction.'"', false);
    })->with([
        'Arabic' => ['ar', 'rtl'],
        'English' => ['en', 'ltr'],
    ]);

    it('shows the page title as the heading and in the document title', function (): void {
        app()->setLocale('en');

        $html = (string) $this->blade('<x-layouts::app title="Websites">Body</x-layouts::app>');

        expect($html)->toContain('<title>Websites · Tawasol</title>')
            ->toMatch('#<h1[^>]*>Websites</h1>#');
    });

    it('keeps dashboard pages out of search engines', function (): void {
        $this->blade('<x-layouts::app>Body</x-layouts::app>')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    });

    it('links every dashboard screen', function (): void {
        app()->setLocale('en');

        $html = (string) $this->blade('<x-layouts::app>Body</x-layouts::app>');

        expect($html)->toContain(
            'href="'.route('dashboard').'"',
            'href="'.route('websites.index').'"',
            'href="'.route('leads.index').'"',
            'href="'.route('profile.edit').'"',
            'href="'.route('services.index').'"',
            'href="'.route('settings.account').'"',
        )->not->toContain('aria-disabled="true"');
    });

    it('lists a navigation item as coming soon until its screen exists', function (): void {
        app()->setLocale('en');
        expect(Route::has('calendar.index'))->toBeFalse();

        $html = Blade::render('@include("partials.nav-list", ["label" => "Main", "variant" => "app", "items" => $items])', [
            'items' => [
                ['route' => 'websites.index', 'active' => 'websites.*', 'label' => 'Websites', 'icon' => 'globe'],
                ['route' => 'calendar.index', 'active' => 'calendar.*', 'label' => 'Calendar', 'icon' => 'calendar'],
            ],
        ]);

        expect($html)->toMatch('#<span\s+aria-disabled="true"[^>]*>.*?<span>Calendar</span>.*?Soon#s')
            ->toContain('href="'.route('websites.index').'"')
            ->not->toMatch('#<span\s+aria-disabled="true"[^>]*>(?:(?!</li>).)*<span>Websites</span>#s');
    });

    it('links a screen once its route exists and marks the current one', function (): void {
        expect(Route::has('calendar.index'))->toBeFalse();

        Route::middleware('web')
            ->get('/_test/calendar', fn (): string => Blade::render(
                '@include("partials.nav-list", ["label" => "Main", "variant" => "app", "items" => [["route" => "calendar.index", "active" => "calendar.*", "label" => "Calendar", "icon" => "calendar"]]])',
            ))
            ->name('calendar.index');
        app('router')->getRoutes()->refreshNameLookups();

        $html = $this->withHeader('Accept-Language', 'en')->get('/_test/calendar')->getContent();

        expect($html)->toMatch('#<a\s+href="'.preg_quote(route('calendar.index'), '#').'"\s+aria-current="page"#')
            ->not->toMatch('#<span\s+aria-disabled="true"[^>]*>(?:(?!</li>).)*<span>Calendar</span>#s');
    });

    it('shows a count after a navigation item, with words for screen readers', function (): void {
        $html = Blade::render('@include("partials.nav-list", ["label" => "Main", "variant" => "app", "items" => $items])', [
            'items' => [['route' => 'websites.index', 'active' => 'websites.*', 'label' => 'Websites', 'icon' => 'globe', 'badge' => '3', 'badge_label' => 'New: 3']],
        ]);

        expect($html)->toContain('<span aria-hidden="true">3</span>', '<span class="sr-only">New: 3</span>');
    });

    it('shows header actions next to the title', function (): void {
        $this->blade(<<<'BLADE'
            <x-layouts::app title="Websites">
                <x-slot:actions><a href="/new">New website</a></x-slot:actions>
                Body
            </x-layouts::app>
            BLADE)
            ->assertSeeInOrder(['Websites', '<a href="/new">New website</a>', 'Body'], false);
    });

    it('renders breadcrumbs with links for earlier steps and the current page last', function (): void {
        $html = (string) $this->blade('<x-layouts::app :breadcrumbs="$crumbs">Body</x-layouts::app>', [
            'crumbs' => [
                ['label' => 'Websites', 'url' => '/websites'],
                ['label' => 'My site', 'url' => '/websites/1'],
            ],
        ]);

        expect($html)->toMatch('#<a href="/websites"[^>]*>Websites</a>#')
            ->toMatch('#<span\s+aria-current="page"[^>]*>My site</span>#')
            ->not->toContain('href="/websites/1"');
    });

    it('shows a one-time status message', function (): void {
        session()->flash('status', 'Website published.');

        $this->blade('<x-layouts::app>Body</x-layouts::app>')
            ->assertSee('role="status"', false)
            ->assertSeeText('Website published.');
    });

    it('shows a one-time error message as an alert', function (): void {
        session()->flash('error', 'Publishing failed.');

        $this->blade('<x-layouts::app>Body</x-layouts::app>')
            ->assertSee('role="alert"', false)
            ->assertSeeText('Publishing failed.');
    });
});

describe('admin layout', function (): void {
    it('shows the admin navigation and marks the area as admin', function (): void {
        app()->setLocale('en');

        $this->blade('<x-layouts::admin title="Users">Body</x-layouts::admin>')
            ->assertSeeText('Admin')
            ->assertSee('aria-label="Admin navigation"', false)
            ->assertSeeText('Workspaces')
            ->assertDontSee('aria-label="Main navigation"', false);
    });
});

describe('guest layout', function (): void {
    it('renders the page inside the card under its title', function (): void {
        app()->setLocale('ar');

        $this->blade('<x-layouts::guest title="تسجيل الدخول"><form id="login"></form></x-layouts::guest>')
            ->assertSee('dir="rtl"', false)
            ->assertSeeInOrder(['تسجيل الدخول', '<form id="login"></form>'], false);
    });
});

describe('preview layout', function (): void {
    it('uses the website language even when the dashboard language differs', function (): void {
        app()->setLocale('ar');

        $this->blade('<x-layouts::preview :locale="$locale">Site</x-layouts::preview>', ['locale' => Locale::English])
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    });
});

describe('language switcher', function (): void {
    it('offers only the languages other than the current one', function (string $current, string $offered, string $label): void {
        app()->setLocale($current);

        $this->blade('<x-layouts::guest>Body</x-layouts::guest>')
            ->assertSee('action="'.route('locale.update').'"', false)
            ->assertSee('value="'.$offered.'"', false)
            ->assertDontSee('value="'.$current.'"', false)
            ->assertSeeText($label);
    })->with([
        'from Arabic' => ['ar', 'en', 'English'],
        'from English' => ['en', 'ar', 'العربية'],
    ]);
});

describe('icon component', function (): void {
    it('mirrors directional icons in right-to-left layouts', function (): void {
        $this->blade('<x-ui.icon name="chevron-end" />')
            ->assertSee('rtl:-scale-x-100', false);

        $this->blade('<x-ui.icon name="home" />')
            ->assertDontSee('rtl:-scale-x-100', false);
    });

    it('fails loudly on an unknown icon name', function (): void {
        expect(fn () => $this->blade('<x-ui.icon name="not-an-icon" />'))
            ->toThrow('Unknown icon [not-an-icon].');
    });
});
