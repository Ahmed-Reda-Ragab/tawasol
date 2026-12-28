<?php

declare(strict_types=1);

use App\Modules\Sites\Models\Website;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    $this->website = Website::factory()->create();
});

/**
 * A full style panel submission: the Minimal theme's defaults with some choices replaced.
 *
 * @param  array<string, mixed>  $choices
 * @return array<string, mixed>
 */
function styleChoices(array $choices = []): array
{
    return ['palette' => 'default', 'font_pair' => 'default', 'radius' => 'soft', ...$choices];
}

it('shows the theme\'s palettes, font pairs and corners beside a live preview', function (): void {
    $this->get(route('websites.style.edit', $this->website))
        ->assertOk()
        ->assertSee(__('style.intro', ['theme' => __('themes.minimal.name')]))
        ->assertSeeInOrder([__('style.palettes.default'), __('themes.minimal.palettes.ocean'), __('themes.minimal.palettes.forest'), __('themes.minimal.palettes.plum'), __('style.palettes.custom')])
        ->assertSee(__('style.fonts.pair', ['heading' => "\u{2068}Cairo\u{2069}", 'body' => "\u{2068}Cairo\u{2069}"]))
        ->assertSee(__('style.fonts.sample_ar'))
        ->assertSee('--font-cairo: "Cairo"', false)
        ->assertSeeInOrder([__('style.radius.sharp'), __('style.radius.soft'), __('style.radius.round')])
        ->assertSee('action="'.route('websites.style.update', $this->website).'"', false)
        ->assertSee('src="'.route('websites.preview', ['website' => $this->website, 'embed' => 1]).'"', false)
        ->assertDontSee(__('style.reset'));
});

it('starts from the saved choices and offers a reset', function (): void {
    $this->website->update(['theme' => ['minimal' => ['colors' => ['primary' => '#1e3a5f', 'accent' => '#b45309'], 'font_pair' => 'cairo', 'radius' => 'round']]]);

    $this->get(route('websites.style.edit', $this->website))
        ->assertOk()
        ->assertViewHas('selected', ['palette' => 'custom', 'primary' => '#1e3a5f', 'accent' => '#b45309', 'font_pair' => 'cairo', 'radius' => 'round'])
        ->assertSee(__('style.reset'))
        ->assertSee('action="'.route('websites.style.destroy', $this->website).'"', false);
});

it('is linked from the website page and from the current theme in the gallery', function (): void {
    $this->get(route('websites.show', $this->website))->assertOk()->assertSee(route('websites.style.edit', $this->website), false);
    $this->get(route('websites.themes', $this->website))->assertOk()->assertSee(route('websites.style.edit', $this->website), false);
});

it('saves the style under the current theme', function (): void {
    $this->put(route('websites.style.update', $this->website), styleChoices(['palette' => 'ocean', 'font_pair' => 'cairo', 'radius' => 'round']))
        ->assertRedirect(route('websites.style.edit', $this->website))
        ->assertSessionHas('status', __('style.status.saved'));

    expect($this->website->fresh()->theme)->toEqual(['minimal' => ['palette' => 'ocean', 'font_pair' => 'cairo', 'radius' => 'round']]);
});

it('saves custom colours in lower case and ignores them for a palette', function (string $palette, array $expected): void {
    $this->put(route('websites.style.update', $this->website), styleChoices(['palette' => $palette, 'colors' => ['primary' => '#1E3A5F', 'accent' => '#B45309']]))
        ->assertSessionHasNoErrors();

    expect($this->website->fresh()->styleFor('minimal'))->toEqual($expected);
})->with([
    'custom' => ['custom', ['colors' => ['primary' => '#1e3a5f', 'accent' => '#b45309']]],
    'a palette' => ['forest', ['palette' => 'forest']],
]);

it('stores nothing for the theme\'s own choices', function (): void {
    $this->website->update(['theme' => ['minimal' => ['palette' => 'ocean']]]);

    $this->put(route('websites.style.update', $this->website), styleChoices(['font_pair' => 'plex']))
        ->assertSessionHasNoErrors();

    expect($this->website->fresh()->theme)->toBeNull();
});

it('keeps each theme\'s style, so switching back restores it', function (): void {
    $this->put(route('websites.style.update', $this->website), styleChoices(['palette' => 'ocean', 'radius' => 'sharp']));
    $this->put(route('websites.theme.update', $this->website), ['theme' => 'modern']);
    $this->put(route('websites.style.update', $this->website), styleChoices(['palette' => 'emerald', 'radius' => 'round']));

    $this->get(route('websites.preview', $this->website))->assertOk()->assertSee('--site-primary: #34d399', false);

    $this->put(route('websites.theme.update', $this->website), ['theme' => 'minimal']);

    expect($this->website->fresh()->theme)->toEqual([
        'minimal' => ['palette' => 'ocean', 'radius' => 'sharp'],
        'modern' => ['palette' => 'emerald'],
    ]);

    $this->get(route('websites.preview', $this->website))
        ->assertOk()
        ->assertSee('--site-primary: #1d4ed8', false)
        ->assertSee('--site-radius: 0.25rem', false);
});

it('rejects choices the theme does not offer and saves nothing', function (array $choices, string $field): void {
    $this->from(route('websites.style.edit', $this->website))
        ->put(route('websites.style.update', $this->website), $choices)
        ->assertRedirect(route('websites.style.edit', $this->website))
        ->assertSessionHasErrors($field);

    expect($this->website->fresh()->theme)->toBeNull();
})->with([
    'no palette' => [styleChoices(['palette' => null]), 'palette'],
    'an unknown palette' => [styleChoices(['palette' => 'neon']), 'palette'],
    'another theme\'s palette' => [styleChoices(['palette' => 'emerald']), 'palette'],
    'custom without colours' => [styleChoices(['palette' => 'custom']), 'colors.primary'],
    'a named colour' => [styleChoices(['palette' => 'custom', 'colors' => ['primary' => 'red', 'accent' => '#b45309']]), 'colors.primary'],
    'CSS after a colour' => [styleChoices(['palette' => 'custom', 'colors' => ['primary' => '#1e3a5f', 'accent' => '#b45309;}body{display:none']]), 'colors.accent'],
    'a url() colour' => [styleChoices(['palette' => 'custom', 'colors' => ['primary' => 'url(https://evil.test/x)', 'accent' => '#b45309']]), 'colors.primary'],
    'an expression() colour' => [styleChoices(['palette' => 'custom', 'colors' => ['primary' => 'expression(alert(1))', 'accent' => '#b45309']]), 'colors.primary'],
    'an extra colour' => [styleChoices(['palette' => 'custom', 'colors' => ['primary' => '#1e3a5f', 'accent' => '#b45309', 'ink' => '#000000']]), 'colors'],
    'an unknown font pair' => [styleChoices(['font_pair' => 'comic-sans']), 'font_pair'],
    'an unknown radius' => [styleChoices(['radius' => 'pill']), 'radius'],
]);

it('explains a badly formed colour in the owner\'s language', function (string $locale): void {
    $this->workspace->owner->forceFill(['locale' => $locale])->save();

    $this->putJson(route('websites.style.update', $this->website), styleChoices(['palette' => 'custom', 'colors' => ['primary' => '#12', 'accent' => '#b45309']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['colors.primary' => __('style.validation.hex', ['attribute' => __('style.fields.primary', [], $locale)], $locale)]);
})->with(['ar', 'en']);

it('refuses custom colours that are hard to read with a localized 422', function (string $locale): void {
    $this->workspace->owner->forceFill(['locale' => $locale])->save();

    $this->putJson(route('websites.style.update', $this->website), styleChoices(['palette' => 'custom', 'colors' => ['primary' => '#8b5cf6', 'accent' => '#fbbf24']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'colors.primary' => __('style.validation.primary_contrast', ['ratio' => '4.45'], $locale),
            'colors.accent' => __('style.validation.accent_contrast', ['ratio' => '1.66'], $locale),
        ]);

    expect($this->website->fresh()->theme)->toBeNull();
})->with(['ar', 'en']);

it('accepts custom colours that pass, with near-black text on a light primary', function (): void {
    $this->put(route('websites.style.update', $this->website), styleChoices(['palette' => 'custom', 'colors' => ['primary' => '#fbbf24', 'accent' => '#0e7490']]))
        ->assertSessionHasNoErrors();

    $this->get(route('websites.preview', $this->website))
        ->assertOk()
        ->assertSee('--site-primary: #fbbf24', false)
        ->assertSee('--site-on-primary: #111111', false)
        ->assertSee('--site-accent: #0e7490', false);
});

it('prints the saved style and loads its fonts on the preview', function (): void {
    $this->website->update(['theme' => ['minimal' => ['palette' => 'ocean', 'font_pair' => 'cairo', 'radius' => 'sharp']]]);

    $this->get(route('websites.preview', $this->website))
        ->assertOk()
        ->assertSee('--site-primary: #1d4ed8', false)
        ->assertSee('--site-base-surface: #f3f6fb', false)
        ->assertSee('--site-font-heading: var(--font-cairo)', false)
        ->assertSee('--font-cairo: "Cairo"', false)
        ->assertSee('--site-radius: 0.25rem', false)
        ->assertDontSee('--site-primary: #0f766e', false);
});

it('previews unsaved choices without saving them', function (): void {
    $this->website->update(['theme' => ['minimal' => ['palette' => 'ocean']]]);

    $this->get(route('websites.preview', ['website' => $this->website, 'embed' => 1, 'style' => ['palette' => 'forest', 'font_pair' => 'readex', 'radius' => 'round']]))
        ->assertOk()
        ->assertSee('--site-primary: #166534', false)
        ->assertSee('--font-readex-pro: "Readex Pro"', false)
        ->assertSee('--site-radius: 1.5rem', false);

    expect($this->website->fresh()->styleFor('minimal'))->toBe(['palette' => 'ocean']);
});

it('never prints an unchecked preview value into the page', function (array $style): void {
    $response = $this->get(route('websites.preview', ['website' => $this->website, 'embed' => 1, 'style' => $style]))->assertOk();

    expect($response->getContent())->not->toContain('evil.test')->not->toContain('}body{')->not->toContain('expression(')
        ->and($response->getContent())->toContain('--site-primary: #0f766e', '--site-radius: 1.5rem');
})->with([
    'CSS after a colour' => [['colors' => ['primary' => 'red;}body{display:none', 'accent' => '#b45309'], 'radius' => 'round']],
    'a url() colour' => [['colors' => ['primary' => '#1e3a5f', 'accent' => 'url(https://evil.test/x)'], 'radius' => 'round']],
    'an expression() palette' => [['palette' => 'expression(alert(1))', 'radius' => 'round']],
    'a font pair with CSS in it' => [['font_pair' => 'plex), url(https://evil.test/x', 'radius' => 'round']],
]);

it('dresses each theme of the gallery in the style saved for it', function (): void {
    $this->website->update(['theme' => ['modern' => ['palette' => 'emerald']]]);

    $this->get(route('websites.preview', ['website' => $this->website, 'theme' => 'modern', 'embed' => 1]))
        ->assertOk()
        ->assertSee('--site-primary: #34d399', false);

    $this->get(route('websites.preview', ['website' => $this->website, 'theme' => 'executive', 'embed' => 1]))
        ->assertOk()
        ->assertSee('--site-primary: #1e3a5f', false);
});

it('resets the style of the current theme only', function (): void {
    $this->website->update(['theme' => ['minimal' => ['palette' => 'ocean'], 'modern' => ['palette' => 'emerald']]]);

    $this->delete(route('websites.style.destroy', $this->website))
        ->assertRedirect(route('websites.style.edit', $this->website))
        ->assertSessionHas('status', __('style.status.reset'));

    expect($this->website->fresh()->theme)->toBe(['modern' => ['palette' => 'emerald']]);
});

it('keeps the panel inside the workspace', function (): void {
    workspaceIsolation(fn (): Website => Website::factory()->create())
        ->view(fn (Website $website): string => route('websites.style.edit', $website))
        ->update(fn (Website $website): string => route('websites.style.update', $website), styleChoices(['palette' => 'ocean']))
        ->delete(fn (Website $website): string => route('websites.style.destroy', $website))
        ->assert();
});

it('is only for signed-in owners', function (): void {
    auth()->logout();

    $this->get(route('websites.style.edit', $this->website))->assertRedirect(route('login'));
    $this->put(route('websites.style.update', $this->website), styleChoices(['palette' => 'ocean']))->assertRedirect(route('login'));
    $this->delete(route('websites.style.destroy', $this->website))->assertRedirect(route('login'));

    expect($this->website->fresh()->theme)->toBeNull();
});
