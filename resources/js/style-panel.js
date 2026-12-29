/**
 * The style panel (websites/style.blade.php, P1-08).
 *
 * - Keeps the owner's choices: palette, custom colours, font pair and corners, and the page
 *   chrome (P2-08): header layout, sticky header, footer and button style.
 * - Checks custom colours live with the WCAG math of App\Support\Color\Contrast.
 *   The server checks them again on save.
 * - Reloads the preview with the pending choices as websites.preview?embed=1&style[…].
 *   The server passes them through Theme::withOverrides() before printing any CSS.
 */
const HEX = /^#[0-9a-f]{6}$/i;
const WHITE = '#ffffff';
const NEAR_BLACK = '#111111';
const AA_TEXT = 4.5;
const AA_GRAPHICS = 3;

const channel = (value) => {
    const share = value / 255;

    return share <= 0.04045 ? share / 12.92 : ((share + 0.055) / 1.055) ** 2.4;
};

/**
 * Relative luminance of a #rrggbb colour, from 0 (black) to 1 (white).
 */
export const luminance = (hex) => {
    const [red, green, blue] = [1, 3, 5].map((start) => channel(parseInt(hex.slice(start, start + 2), 16)));

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
};

/**
 * The contrast ratio of two #rrggbb colours, from 1 to 21.
 */
export const contrast = (first, second) => {
    const [one, two] = [luminance(first), luminance(second)];

    return (Math.max(one, two) + 0.05) / (Math.min(one, two) + 0.05);
};

/**
 * @param {{
 *   palette: string,
 *   primary: string,
 *   accent: string,
 *   fontPair: string,
 *   radius: string,
 *   header: string,
 *   stickyHeader: boolean,
 *   footer: string,
 *   buttons: string,
 *   background: string,
 *   radii: Record<string, string>,
 *   previewUrl: string,
 *   messages: { ratio: string, pass: string, failPrimary: string, failAccent: string, invalid: string },
 * }} config
 */
export const stylePanel = (config) => ({
    palette: config.palette,
    primary: config.primary,
    accent: config.accent,
    fontPair: config.fontPair,
    radius: config.radius,
    header: config.header,
    stickyHeader: config.stickyHeader,
    footer: config.footer,
    buttons: config.buttons,
    messages: config.messages,
    previewTimer: null,

    init() {
        ['palette', 'primary', 'accent', 'fontPair', 'radius', 'header', 'stickyHeader', 'footer', 'buttons'].forEach((key) =>
            this.$watch(key, () => this.queuePreview()),
        );
    },

    /**
     * The rem value of the chosen corners, for the button samples.
     */
    radiusValue() {
        return config.radii[this.radius] ?? '';
    },

    isHex(value) {
        return HEX.test(value ?? '');
    },

    /**
     * The text colour a custom primary gets: white or near-black, whichever reads better.
     */
    onPrimary() {
        if (!this.isHex(this.primary)) {
            return WHITE;
        }

        return contrast(this.primary, NEAR_BLACK) > contrast(this.primary, WHITE) ? NEAR_BLACK : WHITE;
    },

    primaryRatio() {
        return this.isHex(this.primary) ? contrast(this.primary, this.onPrimary()) : null;
    },

    accentRatio() {
        return this.isHex(this.accent) ? contrast(this.accent, config.background) : null;
    },

    primaryPasses() {
        return (this.primaryRatio() ?? 0) >= AA_TEXT;
    },

    accentPasses() {
        return (this.accentRatio() ?? 0) >= AA_GRAPHICS;
    },

    /**
     * A ratio as "4.49:1", rounded down so a failing one never shows as passing.
     */
    ratioText(ratio) {
        if (ratio === null) {
            return this.messages.invalid;
        }

        return this.messages.ratio.replace(':ratio', (Math.floor(ratio * 100) / 100).toFixed(2));
    },

    swatchStyle(colour, text) {
        return this.isHex(colour) ? `background-color: ${colour}; color: ${text}` : '';
    },

    /**
     * The preview with the pending choices. Defaults are left out, as the server stores them.
     */
    previewUrl() {
        const url = new URL(config.previewUrl, window.location.origin);

        url.searchParams.set('style[radius]', this.radius);

        if (this.palette === 'custom') {
            url.searchParams.set('style[colors][primary]', this.primary.toLowerCase());
            url.searchParams.set('style[colors][accent]', this.accent.toLowerCase());
        } else if (this.palette !== 'default') {
            url.searchParams.set('style[palette]', this.palette);
        }

        if (this.fontPair !== 'default') {
            url.searchParams.set('style[font_pair]', this.fontPair);
        }

        url.searchParams.set('style[header]', this.header);
        url.searchParams.set('style[sticky_header]', this.stickyHeader ? '1' : '0');
        url.searchParams.set('style[footer]', this.footer);
        url.searchParams.set('style[buttons]', this.buttons);

        return url.toString();
    },

    /**
     * Reloads the preview shortly after the last change; waits while a custom colour is incomplete.
     */
    queuePreview() {
        if (this.palette === 'custom' && !(this.isHex(this.primary) && this.isHex(this.accent))) {
            return;
        }

        clearTimeout(this.previewTimer);
        this.previewTimer = setTimeout(() => {
            this.$refs.preview?.setAttribute('src', this.previewUrl());
        }, 400);
    },
});
