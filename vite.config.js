import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

/*
 * Each public website theme has its own CSS bundle, so a website only downloads
 * its theme's styles (plan §5.6). Add a theme's entry here and in
 * App\Modules\Sites\Themes\Themes.
 */
const themes = ['minimal', 'modern', 'executive', 'vcard', 'tech'];

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/site.js',
                ...themes.map((theme) => `resources/css/sites/${theme}.css`),
            ],
            refresh: true,
            // The plugin downloads the files at build time and serves them
            // from public/build, so no request goes to a font CDN. Pages load
            // only the fonts they name with @fonts('alias').
            fonts: [
                // Dashboard, the Minimal and Executive themes, and the Tech theme's body text: Arabic and Latin in one design.
                bunny('IBM Plex Sans Arabic', {
                    weights: [400, 500, 600, 700],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 400 }, { weight: 600 }],
                }),
                // Modern theme, and the Tech theme's headings.
                bunny('Readex Pro', {
                    weights: [400, 500, 600, 700],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 400 }, { weight: 700 }],
                }),
                // Executive theme headings: a classic serif with Arabic and Latin.
                bunny('Amiri', {
                    weights: [400, 700],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 700 }],
                }),
                // vCard theme.
                bunny('Tajawal', {
                    weights: [400, 500, 700, 800],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 400 }, { weight: 700 }],
                }),
                // Style panel font pairs (App\Modules\Sites\Themes\Themes::FONT_PAIRS).
                // Every font there needs Arabic and Latin glyphs.
                bunny('Cairo', {
                    weights: [400, 500, 600, 700, 800],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 400 }, { weight: 700 }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
