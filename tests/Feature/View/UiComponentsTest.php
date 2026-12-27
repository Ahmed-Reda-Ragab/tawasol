<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

describe('button', function (): void {
    it('renders a non-submitting button by default', function (): void {
        expect((string) $this->blade('<x-ui.button>Save</x-ui.button>'))
            ->toMatch('#<button[^>]*\stype="button"[^>]*>\s*Save\s*</button>#');
    });

    it('keeps an explicit submit type', function (): void {
        expect((string) $this->blade('<x-ui.button type="submit">Save</x-ui.button>'))
            ->toContain('type="submit"')
            ->not->toContain('type="button"');
    });

    it('renders a link when given an href', function (): void {
        expect((string) $this->blade('<x-ui.button href="/websites/create" icon="plus">New website</x-ui.button>'))
            ->toMatch('#<a href="/websites/create"[^>]*>\s*<svg#')
            ->not->toContain('<button');
    });

    it('fails loudly on an unknown variant', function (): void {
        expect(fn () => $this->blade('<x-ui.button variant="loud">Save</x-ui.button>'))
            ->toThrow('Unknown button variant [loud].');
    });
});

describe('input', function (): void {
    it('links the label to the input', function (): void {
        $html = (string) $this->blade('<x-ui.input name="email" label="Email" required />');

        expect($html)->toMatch('#<label\s+for="email"[^>]*>\s*Email#')
            ->toMatch('#<input\s+type="text"\s+name="email"\s+id="email"#')
            ->toContain('aria-hidden="true">*</span>');
    });

    it('shows the validation error and points the input at it', function (): void {
        $html = (string) $this->withViewErrors(['email' => 'The email field is required.'])
            ->blade('<x-ui.input name="email" label="Email" hint="We never share it." />');

        expect($html)->toContain('aria-invalid="true"')
            ->toContain('aria-describedby="email-hint email-error"')
            ->toMatch('#<p id="email-error"[^>]*>The email field is required.</p>#');
    });

    it('maps array names to dot-notation errors and safe ids', function (): void {
        $html = (string) $this->withViewErrors(['profile.name.en' => 'The name is required.'])
            ->blade('<x-ui.input name="profile[name][en]" label="Name" />');

        expect($html)->toContain('name="profile[name][en]"')
            ->toContain('id="profile-name-en"')
            ->toContain('The name is required.');
    });

    it('refills the previous value after a failed submit', function (): void {
        $html = renderAfterFailedSubmit('<x-ui.input name="name" value="Default" />', ['name' => 'Mona']);

        expect($html)->toContain('value="Mona"')
            ->not->toContain('value="Default"');
    });

    it('never refills a password', function (): void {
        $html = renderAfterFailedSubmit('<x-ui.input type="password" name="password" />', ['password' => 'secret-value']);

        expect($html)->not->toContain('secret-value');
    });

    it('keeps email, url and phone fields left-to-right on Arabic pages', function (string $type): void {
        expect((string) $this->blade('<x-ui.input type="'.$type.'" name="field" />'))
            ->toContain('dir="ltr"');
    })->with(['email', 'url', 'tel']);

    it('escapes the value', function (): void {
        expect((string) $this->blade('<x-ui.input name="name" :value="$value" />', ['value' => '"><script>alert(1)</script>']))
            ->not->toContain('<script>alert(1)</script>');
    });
});

describe('textarea', function (): void {
    it('refills the previous value as escaped text', function (): void {
        $html = renderAfterFailedSubmit('<x-ui.textarea name="bio" label="Bio" />', ['bio' => '<b>Hello</b>']);

        expect($html)->toContain('&lt;b&gt;Hello&lt;/b&gt;</textarea>')
            ->toContain('rows="4"');
    });
});

describe('select', function (): void {
    it('selects the given value', function (): void {
        $html = (string) $this->blade('<x-ui.select name="currency" :options="$options" value="USD" />', [
            'options' => ['EGP' => 'Egyptian pound', 'USD' => 'US dollar'],
        ]);

        expect($html)->toContain('<option value="USD" selected>US dollar</option>')
            ->toContain('<option value="EGP" >Egyptian pound</option>');
    });

    it('prefers the previous choice after a failed submit', function (): void {
        $html = renderAfterFailedSubmit(
            '<x-ui.select name="currency" :options="[\'EGP\' => \'Egyptian pound\', \'USD\' => \'US dollar\']" value="USD" />',
            ['currency' => 'EGP'],
        );

        expect($html)->toContain('<option value="EGP" selected>Egyptian pound</option>')
            ->toContain('<option value="USD" >US dollar</option>');
    });

    it('selects the placeholder when nothing is chosen', function (): void {
        expect((string) $this->blade('<x-ui.select name="currency" :options="[\'EGP\' => \'EGP\']" placeholder="Choose…" />'))
            ->toContain('<option value="" selected>Choose…</option>');
    });
});

describe('error', function (): void {
    it('renders nothing when the field has no error', function (): void {
        expect(trim((string) $this->blade('<x-ui.error for="email" />')))->toBe('');
    });
});

describe('card', function (): void {
    it('renders the title, body and footer in order', function (): void {
        $this->blade(<<<'BLADE'
            <x-ui.card title="Profile" description="Shown on every website.">
                Body
                <x-slot:footer><button>Save</button></x-slot:footer>
            </x-ui.card>
            BLADE)
            ->assertSeeInOrder(['<h2', 'Profile', 'Shown on every website.', 'Body', '<footer', 'Save'], false);
    });

    it('omits the header when there is no title', function (): void {
        expect((string) $this->blade('<x-ui.card>Body</x-ui.card>'))->not->toContain('<header');
    });
});

describe('badge', function (): void {
    it('fails loudly on an unknown color', function (): void {
        expect(fn () => $this->blade('<x-ui.badge color="purple">New</x-ui.badge>'))
            ->toThrow('Unknown badge color [purple].');
    });
});

describe('table', function (): void {
    it('renders the caption for screen readers, the header row and the body', function (): void {
        $this->blade(<<<'BLADE'
            <x-ui.table caption="Leads">
                <x-slot:head><x-ui.table.th>Name</x-ui.table.th></x-slot:head>
                <tr><x-ui.table.td>Mona</x-ui.table.td></tr>
            </x-ui.table>
            BLADE)
            ->assertSeeInOrder(['<caption class="sr-only">Leads</caption>', '<thead', 'scope="col"', 'Name', '<tbody', 'Mona'], false);
    });
});

describe('modal', function (): void {
    it('opens and closes on its own named events and is labelled by its title', function (): void {
        $html = (string) $this->blade('<x-ui.modal name="delete-website" title="Delete website?">Sure?</x-ui.modal>');

        expect($html)->toContain('<dialog')
            ->toContain('x-on:open-modal.window="if ($event.detail === \'delete-website\') $el.showModal()"')
            ->toContain('x-on:close-modal.window="if ($event.detail === \'delete-website\') $el.close()"')
            ->toContain('aria-labelledby="delete-website-title"')
            ->toMatch('#<h2 id="delete-website-title"[^>]*>Delete website\?</h2>#');
    });

    it('gives the close button an accessible name', function (): void {
        app()->setLocale('ar');

        expect((string) $this->blade('<x-ui.modal name="m">Body</x-ui.modal>'))
            ->toContain('<span class="sr-only">إغلاق</span>');
    });
});

describe('tabs', function (): void {
    it('starts on the first tab unless told otherwise', function (?string $active, string $expected): void {
        $html = (string) $this->blade('<x-ui.tabs :tabs="[\'general\' => \'General\', \'seo\' => \'SEO\']" :active="$active">x</x-ui.tabs>', [
            'active' => $active,
        ]);

        expect($html)->toContain('x-data="tabs(\''.$expected.'\')"')
            ->toMatch('#data-tab="'.$expected.'"\s+aria-selected="true"\s+tabindex="0"#');
    })->with([
        'default' => [null, 'general'],
        'explicit' => ['seo', 'seo'],
    ]);

    it('renders one tab per item inside a tablist', function (): void {
        $html = (string) $this->blade('<x-ui.tabs :tabs="[\'general\' => \'General\', \'seo\' => \'SEO\']" label="Settings">x</x-ui.tabs>');

        expect($html)->toContain('role="tablist"')
            ->toContain('aria-label="Settings"')
            ->and(substr_count($html, 'role="tab"'))->toBe(2);
    });
});

describe('locale tabs', function (): void {
    it('shows a tab per language, named in that language', function (): void {
        $html = (string) $this->blade('<x-form.locale-tabs><x-form.locale-panel locale="ar">ع</x-form.locale-panel><x-form.locale-panel locale="en">E</x-form.locale-panel></x-form.locale-tabs>');

        expect($html)->toContain('role="tablist"')
            ->toContain('العربية')
            ->toContain('English');
    });

    it('shows no tabs for a single-language website', function (): void {
        $html = (string) $this->blade('<x-form.locale-tabs :locales="[\'en\']"><x-form.locale-panel locale="en">E</x-form.locale-panel></x-form.locale-tabs>');

        expect($html)->not->toContain('role="tablist"')
            ->toContain('x-data="{ tabbed: false, isActive: () => true }"');
    });

    it('opens on the first language with a validation error and flags it', function (): void {
        $html = (string) $this->withViewErrors(['headline.en' => 'The headline is required.'])
            ->blade('<x-form.locale-tabs><x-form.locale-panel locale="ar">ع</x-form.locale-panel><x-form.locale-panel locale="en">E</x-form.locale-panel></x-form.locale-tabs>');

        expect($html)->toContain('x-data="tabs(\'en\')"')
            ->and(substr_count($html, 'bg-red-500'))->toBe(1);
    });

    it('types each panel\'s fields in its language while labels follow the dashboard', function (string $locale, string $direction): void {
        app()->setLocale($locale === 'ar' ? 'en' : 'ar');

        $html = (string) $this->blade(
            '<x-form.locale-panel :locale="$locale"><x-ui.input name="headline" label="Headline" /><x-ui.textarea name="bio" /></x-form.locale-panel>',
            ['locale' => $locale],
        );

        expect($html)
            ->toMatch('#<input[^>]*\slang="'.$locale.'"#')
            ->toMatch('#<input[^>]*\sdir="'.$direction.'"#')
            ->toMatch('#<textarea[^>]*\slang="'.$locale.'"#')
            ->toMatch('#<textarea[^>]*\sdir="'.$direction.'"#')
            ->not->toMatch('#<(div|label)[^>]*\s(lang|dir)="#');
    })->with([
        'Arabic on an English dashboard' => ['ar', 'rtl'],
        'English on an Arabic dashboard' => ['en', 'ltr'],
    ]);

    it('keeps email fields left-to-right inside an Arabic panel', function (): void {
        expect((string) $this->blade('<x-form.locale-panel locale="ar"><x-ui.input type="email" name="email" /></x-form.locale-panel>'))
            ->toMatch('#<input[^>]*\sdir="ltr"#');
    });

    it('leaves fields outside a panel in the page language and direction', function (): void {
        expect((string) $this->blade('<x-ui.input name="name" /><x-ui.textarea name="bio" />'))
            ->not->toMatch('#\s(lang|dir)="#');
    });
});

describe('empty state', function (): void {
    it('shows the title, description and next action', function (): void {
        $this->blade('<x-ui.empty-state title="No leads yet" description="Share your website."><a href="/w">Open</a></x-ui.empty-state>')
            ->assertSeeInOrder(['No leads yet', 'Share your website.', '<a href="/w">Open</a>'], false);
    });
});

describe('pagination', function (): void {
    it('shows the range, page links and both directions on a middle page', function (): void {
        app()->setLocale('en');
        $paginator = new LengthAwarePaginator(range(1, 10), 30, 10, 2, ['path' => '/leads']);

        $html = (string) $this->blade('{{ $paginator->links() }}', ['paginator' => $paginator]);

        expect($html)->toContain('Showing 11 to 20 of 30')
            ->toMatch('#href="/leads\?page=1" rel="prev"#')
            ->toMatch('#href="/leads\?page=3" rel="next"#')
            ->toMatch('#<span aria-current="page"[^>]*>2</span>#')
            ->toContain('aria-label="Go to page 3"');
    });

    it('disables previous on the first page', function (): void {
        $paginator = new LengthAwarePaginator(range(1, 10), 30, 10, 1, ['path' => '/leads']);

        expect((string) $this->blade('{{ $paginator->links() }}', ['paginator' => $paginator]))
            ->not->toContain('rel="prev"')
            ->toContain('aria-disabled="true"');
    });

    it('renders nothing when everything fits on one page', function (): void {
        $paginator = new LengthAwarePaginator(range(1, 5), 5, 10, 1, ['path' => '/leads']);

        expect(trim((string) $this->blade('{{ $paginator->links() }}', ['paginator' => $paginator])))->toBe('');
    });

    it('offers previous and next for simple pagination', function (): void {
        $paginator = new Paginator(range(1, 11), 10, 2, ['path' => '/leads']);

        expect((string) $this->blade('{{ $paginator->links() }}', ['paginator' => $paginator]))
            ->toContain('rel="prev"')
            ->toContain('rel="next"')
            ->not->toContain('aria-current="page"');
    });
});
