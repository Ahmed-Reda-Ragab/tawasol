<?php

declare(strict_types=1);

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
